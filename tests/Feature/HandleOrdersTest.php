<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class HandleOrdersTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Product $product;

    protected ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->user = User::factory()->create(['role' => 'user']);
        $category = Category::factory()->create();
        $this->product = Product::factory()->create([
            'vendor_id' => null,
            'category_id' => $category->id,
            'price' => 100,
            'is_active' => true,
        ]);
        $this->variant = ProductVariant::factory()->create([
            'product_id' => $this->product->id,
            'price_modifier' => 20,
            'stock' => 10,
        ]);
    }

    private function createCart(User $user, bool $withItem = false, int $quantity = 1): Cart
    {
        $cart = Cart::create([
            'user_id' => $user->id,
            'currency' => 'EGP',
        ]);

        if ($withItem) {
            CartItem::create([
                'cart_id' => $cart->id,
                'product_id' => $this->product->id,
                'variant_id' => $this->variant->id,
                'quantity' => $quantity,
                'unit_price_piastres' => 12000,
            ]);
        }

        return $cart;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function checkoutPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'John Doe',
            'phone' => '01012345678',
            'email' => 'john@example.com',
            'governorate' => 'القاهرة',
            'city' => 'مدينة نصر',
            'street' => '123 Street',
            'building_number' => '10',
            'same_as_shipping' => '1',
        ], $overrides);
    }

    public function test_user_can_add_product_to_cart_at_server_price(): void
    {
        $response = $this->actingAs($this->user)->post(route('user.cart.store'), [
            'product_id' => $this->product->id,
            'variant_id' => $this->variant->id,
            'price' => 1,
        ]);

        $response->assertRedirect(route('user.cart'));
        $this->assertDatabaseHas('carts', ['user_id' => $this->user->id, 'currency' => 'EGP']);
        $this->assertDatabaseHas('cart_items', [
            'product_id' => $this->product->id,
            'variant_id' => $this->variant->id,
            'unit_price_piastres' => 12000,
            'quantity' => 1,
        ]);
    }

    public function test_user_cannot_add_variant_from_another_product(): void
    {
        $otherProduct = Product::factory()->create(['category_id' => $this->product->category_id, 'vendor_id' => null]);
        $response = $this->actingAs($this->user)->post(route('user.cart.store'), [
            'product_id' => $otherProduct->id,
            'variant_id' => $this->variant->id,
        ]);
        $response->assertSessionHasErrors('variant_id');
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_user_can_view_cart_with_calculated_total(): void
    {
        $this->createCart($this->user, true, 2);

        $this->actingAs($this->user)->get(route('user.cart'))
            ->assertOk()->assertViewIs('user.cart')->assertViewHas('total', 240.0);
    }

    public function test_empty_cart_renders_clean_empty_state(): void
    {
        $this->actingAs($this->user)->get(route('user.cart'))
            ->assertOk()
            ->assertViewIs('user.cart')
            ->assertViewHas('total', 0)
            ->assertSee(__('storefront.cart.empty'));
    }

    public function test_user_can_update_quantity_but_cannot_supply_a_price(): void
    {
        $cart = $this->createCart($this->user, true);
        $item = $cart->items()->firstOrFail();

        $this->actingAs($this->user)->put(route('user.cart.update', $cart->id), [
            'items' => [$item->id => ['quantity' => 3, 'price' => 0.01]],
        ])->assertRedirect(route('user.checkout', $cart->id));

        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 3, 'unit_price_piastres' => 12000]);
        $this->assertSame(36000, $cart->fresh()->totalPiastres());
    }

    public function test_customer_cannot_delete_another_customers_cart_item(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $cart = $this->createCart($owner, true);
        $item = $cart->items()->firstOrFail();

        $this->actingAs($this->user)->delete(route('user.cart.item.delete', $item->id))->assertForbidden();
        $this->assertDatabaseHas('cart_items', ['id' => $item->id]);
    }

    public function test_checkout_persists_contact_and_addresses_and_creates_awaiting_approval_order(): void
    {
        $cart = $this->createCart($this->user, true);
        $response = $this->actingAs($this->user)->post(
            route('user.checkout.store', $cart->id),
            $this->checkoutPayload(),
        );

        $saved = Order::query()->where('user_id', $this->user->id)->sole();
        $response->assertRedirect(route('user.order-details', $saved->id));
        $this->assertSame(OrderStatus::AWAITING_APPROVAL->value, $saved->lifecycle_status);
        $this->assertNull($saved->payment_method);
        $this->assertSame('unpaid', $saved->payment_status);
        $this->assertSame('John Doe', $saved->shipping_address['name']);
        $this->assertSame('john@example.com', $saved->shipping_address['email']);
        $this->assertSame($saved->shipping_address['address'], $saved->billing_address['address']);
        $this->assertSame(120.0, (float) $saved->grand_total);
        $this->assertSame(0, $cart->fresh()->items()->count());
    }

    public function test_user_cannot_checkout_foreign_cart(): void
    {
        $cart = $this->createCart(User::factory()->create(['role' => 'user']), true);

        $this->actingAs($this->user)->post(
            route('user.checkout.store', $cart->id),
            $this->checkoutPayload(['name' => 'Hacker', 'email' => 'hacker@example.com']),
        )->assertForbidden();
    }

    public function test_checkout_rejects_stale_price_and_out_of_stock_items(): void
    {
        $cart = $this->createCart($this->user, true);
        $checkout = $this->checkoutPayload();

        $this->product->update(['price' => 101]);
        $this->actingAs($this->user)->post(route('user.checkout.store', $cart->id), $checkout)
            ->assertSessionHasErrors('items');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, (int) $this->variant->fresh()->stock);
        $this->assertSame(0, InventoryMovement::query()->count());

        $this->product->update(['price' => 100]);
        $this->variant->update(['stock' => 0]);
        $this->post(route('user.checkout.store', $cart->id), $checkout)->assertSessionHasErrors('items');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(0, (int) $this->variant->fresh()->stock);
        $this->assertSame(0, InventoryMovement::query()->count());
    }

    public function test_submitting_checkout_again_with_same_idempotency_key_does_not_create_duplicate_order(): void
    {
        $cart = $this->createCart($this->user, true);
        $checkout = $this->checkoutPayload(['idempotency_key' => 'idem-handle-orders-01']);

        $this->actingAs($this->user)->post(route('user.checkout.store', $cart->id), $checkout)
            ->assertRedirect();
        $order = Order::query()->where('idempotency_key', 'idem-handle-orders-01')->sole();

        $this->post(route('user.checkout.store', $cart->id), $checkout)
            ->assertRedirect(route('user.order-details', $order->id));

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(OrderStatus::AWAITING_APPROVAL->value, $order->fresh()->lifecycle_status);
        $this->assertSame(9, (int) $this->variant->fresh()->stock);
        $this->assertSame(1, InventoryMovement::query()->where('reference_id', $order->id)->count());
    }

    public function test_two_carts_cannot_checkout_the_last_variant_unit(): void
    {
        $this->variant->update(['stock' => 1]);
        $firstCart = $this->createCart($this->user, true);
        $secondUser = User::factory()->create(['role' => 'user']);
        $secondCart = $this->createCart($secondUser, true);
        $checkout = $this->checkoutPayload(['name' => 'Customer', 'email' => 'customer@example.com']);

        $this->actingAs($this->user)->post(route('user.checkout.store', $firstCart->id), $checkout)
            ->assertRedirect();
        $this->actingAs($secondUser)->post(route('user.checkout.store', $secondCart->id), $checkout)
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(OrderStatus::AWAITING_APPROVAL->value, Order::query()->sole()->lifecycle_status);
        $this->assertSame(0, (int) $this->variant->fresh()->stock);
        $this->assertSame(1, InventoryMovement::query()->where('variant_id', $this->variant->id)->count());
    }
}
