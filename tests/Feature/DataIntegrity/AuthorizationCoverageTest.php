<?php

namespace Tests\Feature\DataIntegrity;

use App\Http\Middleware\EnsureMfaVerified;
use App\Http\Middleware\RequireOwnerRole;
use App\Models\Blog;
use App\Models\Cart;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Vendor;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Repositories\UserRepository;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthorizationCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_policies_enforce_ownership_roles_and_account_state(): void
    {
        $customer = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'superadmin']);
        $suspended = User::factory()->create(['role' => 'admin', 'status' => 'suspended']);
        $timestampSuspended = User::factory()->create(['role' => 'admin', 'suspended_at' => now()]);
        $cart = Cart::query()->create(['user_id' => $customer->id]);
        $draft = Order::query()->create(['user_id' => $customer->id, 'status' => 'pending']);
        $submitted = Order::query()->create(['user_id' => $customer->id, 'status' => 'processing', 'lifecycle_status' => 'awaiting_approval']);
        $blog = Blog::query()->create(['author_id' => $admin->id, 'title' => 'Fixture', 'content' => 'Content']);
        $subscription = Subscription::query()->create(['user_id' => $customer->id]);

        foreach ([$customer, $other, $admin, $owner, $suspended, $timestampSuspended] as $user) {
            $gate = Gate::forUser($user);
            $own = $user->id === $customer->id;
            $staff = in_array($user->role, ['admin', 'superadmin'], true) && $user->isAccountActive();
            $this->assertSame($own, $gate->allows('view', $cart));
            $this->assertSame($own, $gate->allows('update', $cart));
            $this->assertSame($own, $gate->allows('delete', $cart));
            $this->assertSame($own || $staff, $gate->allows('view', $submitted));
            $this->assertSame($own, $gate->allows('update', $draft));
            $this->assertFalse($gate->allows('update', $submitted));
            $this->assertFalse($gate->allows('delete', $submitted));
            $this->assertSame($user->role === 'user' && $user->isAccountActive(), $gate->allows('create', Order::class));
            $this->assertSame($staff, $gate->allows('create', Blog::class));
            $this->assertSame($staff, $gate->allows('update', $blog));
            $this->assertSame($own || $staff, $gate->allows('view', $subscription));
            $this->assertSame($staff, $gate->allows('update', $subscription));
        }
    }

    public function test_every_admin_route_denies_guests_and_customers(): void
    {
        $customer = User::factory()->create();
        $routes = collect(Route::getRoutes())->filter(fn ($route) => str_starts_with($route->uri(), 'admin/'));
        $this->assertGreaterThan(40, $routes->count());

        foreach ($routes as $route) {
            $uri = preg_replace('/\{[^}]+\}/', '1', $route->uri());
            $middleware = $route->gatherMiddleware();
            $this->assertContains('auth', $middleware, $uri);
            $this->assertContains('role:admin', $middleware, $uri);
            if (! str_starts_with($route->uri(), 'admin/mfa/')) {
                $this->assertContains(EnsureMfaVerified::class, $middleware, $uri);
            }
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                auth()->forgetGuards();
                $guest = $this->call($method, $uri);
                $this->assertContains($guest->getStatusCode(), [302, 401, 403, 404], "$method $uri guest");
                $this->actingAs($customer);
                $response = $this->call($method, $uri);
                $this->assertContains($response->getStatusCode(), [403, 404], "$method $uri customer");
            }
        }
    }

    public function test_every_owner_route_denies_regular_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'mfa_enabled' => true]);
        $routes = collect(Route::getRoutes())->filter(fn ($route) => in_array(RequireOwnerRole::class, $route->gatherMiddleware(), true));
        $this->assertGreaterThanOrEqual(6, $routes->count(), 'Expected staff, settings and audit routes');

        foreach ($routes as $route) {
            $uri = preg_replace('/\{[^}]+\}/', '1', $route->uri());
            $method = $route->methods()[0];
            $this->actingAs($admin)->withSession(['mfa_verified_for_user_id' => $admin->id])
                ->call($method, $uri)->assertForbidden();
        }
    }

    public function test_legacy_blog_writes_require_verified_mfa_while_public_reads_remain_public(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'mfa_enabled' => true]);
        $blog = Blog::query()->create([
            'author_id' => $admin->id,
            'title' => 'Public fixture',
            'content' => 'Content',
            'is_published' => true,
        ]);
        foreach ([
            ['GET', route('blogs.create')],
            ['POST', route('blogs.store')],
            ['GET', route('blogs.edit', $blog)],
            ['PUT', route('blogs.update', $blog)],
            ['DELETE', route('blogs.destroy', $blog)],
        ] as [$method, $uri]) {
            $this->actingAs($admin)->withSession(['mfa_verified_for_user_id' => null])
                ->call($method, $uri)->assertRedirect(route('admin.mfa.challenge'));
        }
        auth()->forgetGuards();
        $this->get(route('blogs.show', $blog))->assertOk();
        $this->assertDatabaseHas('blogs', ['id' => $blog->id]);
    }

    public function test_customer_routes_reject_staff_and_guests(): void
    {
        $staff = User::factory()->create(['role' => 'admin']);
        $routes = collect(Route::getRoutes())->filter(fn ($route) => in_array('role:user', $route->gatherMiddleware(), true));
        $this->assertGreaterThan(10, $routes->count());
        foreach ($routes as $route) {
            $uri = preg_replace('/\{[^}]+\}/', '1', $route->uri());
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                auth()->forgetGuards();
                $this->call($method, $uri)->assertRedirect(route('login'));
                $this->actingAs($staff);
                $response = $this->call($method, $uri);
                $this->assertContains($response->getStatusCode(), [403, 404], "$method $uri staff");
            }
        }
    }

    public function test_owner_can_open_owner_only_read_pages_after_mfa(): void
    {
        $owner = User::factory()->create(['role' => 'superadmin', 'mfa_enabled' => true]);
        foreach (['admin.owner.staff.index', 'admin.owner.settings.index', 'admin.activity-logs.index'] as $name) {
            $this->actingAs($owner)->withSession(['mfa_verified_for_user_id' => $owner->id])
                ->get(route($name))->assertOk();
        }
    }

    public function test_dusk_authentication_routes_are_never_registered(): void
    {
        foreach (Route::getRoutes() as $route) {
            $this->assertFalse(str_starts_with($route->uri(), '_dusk/'), $route->uri());
            $this->assertFalse(str_starts_with($route->getName() ?? '', 'dusk.'), $route->uri());
        }
    }

    public function test_blog_review_deletion_requires_ownership_or_verified_staff_mfa(): void
    {
        $customer = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin', 'mfa_enabled' => true]);
        $owner = User::factory()->create(['role' => 'superadmin', 'mfa_enabled' => true]);
        $blog = Blog::query()->create(['author_id' => $admin->id, 'title' => 'Fixture', 'content' => 'Content']);
        $review = $blog->reviews()->create(['user_id' => $customer->id, 'rate' => 5]);
        $uri = route('blogs.reviews.destroy', $review);

        $this->actingAs($other)->delete($uri)->assertForbidden();
        $this->actingAs($admin)->withSession(['mfa_verified_for_user_id' => null])->delete($uri)->assertForbidden();
        $this->actingAs($admin)->withSession(['mfa_verified_for_user_id' => $owner->id])->delete($uri)->assertForbidden();
        $this->assertDatabaseHas('blog_reviews', ['id' => $review->id]);
        $this->actingAs($admin)->withSession(['mfa_verified_for_user_id' => $admin->id])->delete($uri)->assertRedirect();
        $this->assertDatabaseMissing('blog_reviews', ['id' => $review->id]);

        $review = $blog->reviews()->create(['user_id' => $customer->id, 'rate' => 4]);
        $this->actingAs($owner)->withSession(['mfa_verified_for_user_id' => $owner->id])
            ->delete(route('blogs.reviews.destroy', $review))->assertRedirect();
        $review = $blog->reviews()->create(['user_id' => $customer->id, 'rate' => 3]);
        $this->actingAs($customer)->withSession(['mfa_verified_for_user_id' => null])
            ->delete(route('blogs.reviews.destroy', $review))->assertRedirect();
        $this->assertDatabaseMissing('blog_reviews', ['id' => $review->id]);
    }

    public function test_city_assigned_dashboard_scopes_records_and_does_not_reuse_global_cache(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'mfa_enabled' => true]);
        $owner = User::factory()->create(['role' => 'superadmin']);
        $cairo = User::factory()->create();
        $alex = User::factory()->create();
        $admin->addresses()->create(['city' => 'Cairo']);
        $cairo->addresses()->create(['city' => 'Cairo']);
        $alex->addresses()->create(['city' => 'Alexandria']);
        $cairoVendor = Vendor::factory()->create(['user_id' => $cairo->id]);
        $alexVendor = Vendor::factory()->create(['user_id' => $alex->id]);
        $cairoProduct = Product::factory()->create(['vendor_id' => $cairoVendor->id]);
        $alexProduct = Product::factory()->create(['vendor_id' => $alexVendor->id]);
        $cairoOrder = Order::factory()->create(['user_id' => $cairo->id, 'status' => 'processing']);
        $alexOrder = Order::factory()->create(['user_id' => $alex->id, 'status' => 'processing']);
        $userStats = app(UserRepository::class)->getStatistics($admin);
        $this->assertEquals(1, $userStats['total_users']);
        $this->assertEquals(1, $userStats['customers']);
        $this->assertEquals(0, $userStats['admins']);
        $this->assertEquals(4, app(UserRepository::class)->getStatistics($owner)['total_users']);
        $this->assertEquals(1, app(ProductRepository::class)->getAdminStatistics($admin)['total_products']);
        $this->assertEquals(1, app(OrderRepository::class)->getAdminStatistics($admin)['total_orders']);
        $this->assertEquals(1, app(OrderRepository::class)->getAdminStatistics($admin)['processing_orders']);
        $this->actingAs($admin)->withSession(['mfa_verified_for_user_id' => $admin->id])
            ->get(route('admin.users.index'))->assertOk()
            ->assertViewHas('statistics', fn ($stats) => (int) $stats['total_users'] === 1 && (int) $stats['customers'] === 1);
        $this->assertTrue(Gate::forUser($admin)->allows('view', $cairoOrder));
        $this->assertFalse(Gate::forUser($admin)->allows('view', $alexOrder));
        $this->actingAs($admin)->withSession(['mfa_verified_for_user_id' => $admin->id])
            ->get(route('admin.orders.show', $alexOrder))->assertNotFound();
        foreach ([$cairoProduct, $alexProduct] as $product) {
            InventoryMovement::query()->create([
                'product_id' => $product->id, 'movement_type' => 'in', 'quantity' => 1,
                'previous_stock' => 0, 'new_stock' => 1, 'created_by' => $admin->id,
            ]);
        }

        $service = app(DashboardService::class);
        $this->assertEquals(2, $service->getAdminDashboard($owner)['stats']['orders']['total']);
        $scoped = $service->getAdminDashboard($admin);
        $this->assertEquals(1, $scoped['stats']['orders']['total']);
        $this->assertEquals(1, $scoped['stats']['products']['total']);
        $this->assertSame([$cairoOrder->id], $scoped['recent']['recent_orders']->modelKeys());
        $this->assertSame([$cairoProduct->id], $scoped['recent']['recent_products']->modelKeys());
        $this->actingAs($admin)->withSession(['mfa_verified_for_user_id' => $admin->id])
            ->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('totalOrders', 1)
            ->assertViewHas('topProducts', fn ($products) => $products->modelKeys() === [$cairoProduct->id])
            ->assertViewHas('recentOrders', fn ($orders) => ! $orders->contains('id', $alexOrder->id))
            ->assertViewHas('recentProducts', fn ($products) => ! $products->contains('id', $alexProduct->id));
        $this->actingAs($admin)->withSession(['mfa_verified_for_user_id' => $admin->id])
            ->get(route('admin.inventory.index'))->assertOk()
            ->assertViewHas('movements', fn ($movements) => $movements->count() === 1 && $movements->first()->product_id === $cairoProduct->id);
    }

    public function test_dashboard_uses_lifecycle_status_with_legacy_fallback(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'superadmin']);
        $customer = User::factory()->create();
        $admin->addresses()->create(['city' => 'Cairo']);
        $customer->addresses()->create(['city' => 'Cairo']);
        Order::factory()->create(['user_id' => $customer->id, 'status' => 'processing', 'lifecycle_status' => 'awaiting_approval', 'total_amount' => 100]);
        Order::factory()->create(['user_id' => $customer->id, 'status' => 'processing', 'lifecycle_status' => 'rejected', 'total_amount' => 200]);
        Order::factory()->create(['user_id' => $customer->id, 'status' => 'delivered', 'lifecycle_status' => null, 'total_amount' => 300]);
        foreach ([$owner, $admin] as $actor) {
            $dashboard = app(DashboardService::class)->getAdminDashboard($actor);
            $this->assertEquals(1, $dashboard['stats']['orders']['pending']);
            $this->assertEquals(1, $dashboard['stats']['orders']['cancelled']);
            $this->assertEquals(1, $dashboard['stats']['orders']['completed']);
            $this->assertEquals(0, $dashboard['stats']['orders']['processing']);
            $listStats = app(OrderRepository::class)->getAdminStatistics($actor);
            $this->assertEquals(1, $listStats['pending_orders']);
            $this->assertEquals(1, $listStats['cancelled_orders']);
            $this->assertEquals(400, $listStats['total_revenue']);
        }
    }
}
