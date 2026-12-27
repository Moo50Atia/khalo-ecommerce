<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\UserAddress;
use App\Services\MfaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPlatformAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_must_enroll_and_verify_mfa_before_accessing_protected_controls(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertRedirect(route('admin.mfa.setup'));
        $this->get(route('admin.mfa.setup'))->assertOk();
        $this->post(route('admin.mfa.recovery.regenerate'), ['password' => 'password'])
            ->assertRedirect(route('admin.mfa.setup'));

        $admin->forceFill(['mfa_enabled' => true])->saveQuietly();
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.mfa.challenge'));
        $this->get(route('admin.mfa.setup'))->assertRedirect(route('admin.mfa.challenge'));
        $this->post(route('admin.mfa.confirm'), ['code' => '123456'])->assertForbidden();
        $this->post(route('admin.mfa.recovery.regenerate'), ['password' => 'password'])
            ->assertRedirect(route('admin.mfa.challenge'));
        $this->post(route('admin.mfa.disable'), ['password' => 'password', 'code' => '123456'])
            ->assertRedirect(route('admin.mfa.challenge'));
        $this->withSession(['mfa_verified_for_user_id' => $admin->id + 1])
            ->get(route('admin.dashboard'))->assertRedirect(route('admin.mfa.challenge'));
        $this->withSession(['mfa_verified_for_user_id' => $admin->id])
            ->get(route('admin.dashboard'))->assertOk();
    }

    public function test_regular_admin_cannot_read_or_modify_staff_or_audit_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'superadmin']);
        $customer = User::factory()->create();
        $this->actingAsVerifiedStaff($admin);

        $this->get(route('admin.activity-logs.index'))->assertForbidden();
        $this->get(route('admin.owner.staff.index'))->assertForbidden();
        $this->get(route('admin.owner.settings.index'))->assertForbidden();
        $this->get(route('admin.users.show', $owner))->assertForbidden();
        $this->put(route('admin.users.update', $customer), [
            'name' => $customer->name, 'email' => $customer->email, 'role' => 'admin',
        ])->assertForbidden();
        $this->assertSame('user', $customer->fresh()->role);
        $this->actingAsVerifiedStaff($owner)->get(route('admin.activity-logs.index'))->assertOk();
    }

    public function test_lifecycle_actions_reject_orders_outside_the_admin_city(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();
        UserAddress::factory()->create(['user_id' => $admin->id, 'city' => 'Cairo']);
        UserAddress::factory()->create(['user_id' => $customer->id, 'city' => 'Alexandria']);
        $order = Order::query()->create([
            'user_id' => $customer->id, 'status' => 'processing', 'lifecycle_status' => 'awaiting_approval',
        ]);
        $this->actingAsVerifiedStaff($admin);
        foreach (['approve', 'reject', 'cancel', 'advance'] as $action) {
            $this->post(route('admin.orders.'.$action, $order->id), [
                'reason' => 'Audit fixture', 'status' => 'shipped',
            ])->assertNotFound();
        }
        $this->assertSame('awaiting_approval', $order->fresh()->lifecycle_status);
    }

    public function test_archival_and_deletion_guards_preserve_linked_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id, 'is_active' => true]);
        $order = Order::query()->create(['user_id' => $customer->id, 'status' => 'processing']);
        $this->actingAsVerifiedStaff($admin);

        $this->delete(route('admin.products.destroy', $product))->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => false]);
        $this->from(route('admin.categories.index'))->delete(route('admin.categories.destroy', $category))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->delete(route('admin.users.destroy', $customer))->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $customer->id]);
        $this->assertDatabaseHas('orders', ['id' => $order->id]);
    }

    public function test_city_scoped_admin_cannot_create_an_unassigned_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        UserAddress::factory()->create(['user_id' => $admin->id, 'city' => 'Cairo']);
        $category = Category::factory()->create();
        $this->actingAsVerifiedStaff($admin);

        $this->get(route('admin.products.create'))->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('error');
        $this->post(route('admin.products.store'), [
            'name' => 'Scoped Audit Product', 'description' => 'Synthetic',
            'short_description' => 'Synthetic', 'price' => 10, 'category_id' => $category->id,
        ])->assertForbidden();
        $this->assertDatabaseMissing('products', ['name' => 'Scoped Audit Product']);
        $this->get(route('admin.users.create'))->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');
        $this->post(route('admin.users.store'), [
            'name' => 'Scoped Audit Customer', 'email' => 'scoped-audit@example.test', 'password' => 'password123',
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'scoped-audit@example.test']);
    }

    public function test_verified_staff_can_regenerate_recovery_codes_and_disable_requires_a_code(): void
    {
        $mfa = app(MfaService::class);
        $secret = $mfa->generateSecret();
        $admin = User::factory()->create([
            'role' => 'admin', 'mfa_enabled' => true, 'mfa_secret' => $secret,
        ]);
        $this->actingAsVerifiedStaff($admin);
        $this->post(route('admin.mfa.recovery.regenerate'), ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password');
        $this->post(route('admin.mfa.recovery.regenerate'), ['password' => 'password'])
            ->assertRedirect(route('admin.mfa.setup'));
        $codes = session('mfa_new_recovery_codes');
        $this->assertCount(8, $codes);
        $this->post(route('admin.mfa.disable'), ['password' => 'password', 'code' => 'invalid'])
            ->assertSessionHasErrors('code');
        $this->post(route('admin.mfa.disable'), ['password' => 'password', 'code' => $codes[0]])
            ->assertRedirect(route('admin.mfa.setup'));
        $this->assertFalse($admin->fresh()->mfa_enabled);
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.mfa.setup'));
    }

    public function test_owner_staff_and_settings_validate_and_admin_cannot_submit_them(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'superadmin']);
        $this->actingAsVerifiedStaff($admin);
        $this->post(route('admin.owner.staff.store'), [])->assertForbidden();
        $this->put(route('admin.owner.settings.update'), [])->assertForbidden();
        $this->actingAsVerifiedStaff($owner);
        $this->post(route('admin.owner.staff.store'), ['name' => 'Audit'])->assertSessionHasErrors(['email', 'password']);
        $this->put(route('admin.owner.settings.update'), ['settings' => []])->assertSessionHasErrors('settings');
        $this->put(route('admin.owner.settings.update'), [
            'settings' => [['key' => 'store_name', 'group' => 'general', 'value' => 'Audit Store']],
        ])->assertRedirect(route('admin.owner.settings.index'));
        $this->assertDatabaseHas('store_settings', ['key' => 'store_name', 'value' => 'Audit Store']);
    }

    public function test_blog_author_must_be_staff_in_scope(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();
        $this->actingAsVerifiedStaff($admin)->post(route('admin.blogs.store'), [
            'title' => 'Audit Post', 'content' => 'Synthetic content', 'author_id' => $customer->id,
            'is_published' => false,
        ])->assertForbidden();
        $this->assertDatabaseMissing('blogs', ['title' => 'Audit Post']);
    }
}
