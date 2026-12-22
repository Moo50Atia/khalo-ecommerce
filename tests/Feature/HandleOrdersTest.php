<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->user = User::factory()->create(['role' => 'user']);
        $vendorUser = User::factory()->create(['role' => 'vendor']);
        $vendor = Vendor::factory()->create(['user_id' => $vendorUser->id]);
        $category = Category::factory()->create();
        $this->product = Product::factory()->create([
            'vendor_id' => $vendor->id,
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

    private function pendingOrder(User $user, bool $withItem = false): Order
    {
        $order = Order::factory()->create(['user_id' => $user->id, 'status' => 'pending']);
        if ($withItem) {
            OrderItem::factory()->create([
                'order_id' => $order->id,
                'product_id' => $this->product->id,
                'variant_id' => $this->variant->id,
                'vendor_id' => $this->product->vendor_id,
                'quantity' => 1,
                'price' => 120,
            ]);
        }

        return $order;
    }

    public function test_user_can_add_product_to_cart_at_server_price(): void
    {
        $response = $this->actingAs($this->user)->post(route('user.cart.store'), [
            'product_id' => $this->product->id,
            'variant_id' => $this->variant->id,
            'price' => 1,
        ]);

        $response->assertRedirect(route('user.cart'));
        $this->assertDatabaseHas('orders', ['user_id' => $this->user->id, 'status' => 'pending']);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $this->product->id,
            'variant_id' => $this->variant->id,
            'price' => 120,
            'quantity' => 1,
        ]);
    }

    public function test_user_cannot_add_variant_from_another_product(): void
    {
        $otherProduct = Product::factory()->create(['category_id' => $this->product->category_id, 'vendor_id' => $this->product->vendor_id]);
        $response = $this->actingAs($this->user)->post(route('user.cart.store'), [
            'product_id' => $otherProduct->id,
            'variant_id' => $this->variant->id,
        ]);
        $response->assertSessionHasErrors('variant_id');
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_user_can_view_cart_with_calculated_total(): void
    {
        $order = $this->pendingOrder($this->user);
        OrderItem::factory()->create([
            'order_id' => $order->id, 'product_id' => $this->product->id,
            'variant_id' => $this->variant->id, 'vendor_id' => $this->product->vendor_id,
            'quantity' => 2, 'price' => 120,
        ]);
        $this->actingAs($this->user)->get(route('user.cart'))
            ->assertOk()->assertViewIs('user.cart')->assertViewHas('total', 240);
    }

    public function test_cart_redirects_if_empty(): void
    {
        $this->actingAs($this->user)->get(route('user.cart'))
            ->assertRedirect(route('products.index'))->assertSessionHas('NoProduct');
    }

    public function test_user_can_update_quantity_but_cannot_supply_a_price(): void
    {
        $order = $this->pendingOrder($this->user, true);
        $item = $order->items()->first();
        $this->actingAs($this->user)->put(route('user.cart.update', $order->id), [
            'items' => [$item->id => ['quantity' => 3, 'price' => 0.01]],
        ])->assertRedirect(route('user.checkout', $order->id));
        $this->assertDatabaseHas('order_items', ['id' => $item->id, 'quantity' => 3, 'price' => 120]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'grand_total' => 360]);
    }

    public function test_customer_cannot_update_another_customers_cart_item(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $order = $this->pendingOrder($owner, true);
        $item = $order->items()->first();
        $this->actingAs($this->user)->delete(route('user.cart.item.delete', $item->id))->assertForbidden();
        $this->assertDatabaseHas('order_items', ['id' => $item->id]);
    }

    public function test_checkout_persists_contact_and_addresses_and_completes_order(): void
    {
        $order = $this->pendingOrder($this->user, true);
        $response = $this->actingAs($this->user)->post(route('user.checkout.store', $order->id), [
            'name' => 'John Doe', 'phone' => '123456789', 'email' => 'john@example.com',
            'shipping_address' => '123 Street', 'same_as_shipping' => true,
            'payment_method' => 'cod',
        ]);
        $response->assertRedirect(route('user.orders'));
        $saved = $order->fresh();
        $this->assertSame('processing', $saved->status);
        $this->assertSame('John Doe', $saved->shipping_address['name']);
        $this->assertSame('john@example.com', $saved->shipping_address['email']);
        $this->assertSame('123 Street', $saved->billing_address['address']);
        $this->assertSame(120.0, (float) $saved->grand_total);
    }

    public function test_user_cannot_checkout_foreign_order(): void
    {
        $order = $this->pendingOrder(User::factory()->create(['role' => 'user']), true);
        $this->actingAs($this->user)->post(route('user.checkout.store', $order->id), [
            'name' => 'Hacker', 'phone' => '123456789', 'email' => 'hacker@example.com',
            'shipping_address' => 'Unknown', 'same_as_shipping' => true, 'payment_method' => 'cod',
        ])->assertForbidden();
    }

    public function test_checkout_rejects_stale_price_and_out_of_stock_items(): void
    {
        $order = $this->pendingOrder($this->user, true);
        $this->product->update(['price' => 101]);
        $checkout = [
            'name' => 'John Doe', 'phone' => '123456789', 'email' => 'john@example.com',
            'shipping_address' => '123 Street', 'same_as_shipping' => '1', 'payment_method' => 'cod',
        ];
        $this->actingAs($this->user)->post(route('user.checkout.store', $order->id), $checkout)
            ->assertSessionHasErrors('items');
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(10, (int) $this->variant->fresh()->stock);
        $this->assertSame(0, InventoryMovement::query()->count());

        $this->product->update(['price' => 100]);
        $this->variant->update(['stock' => 0]);
        $this->post(route('user.checkout.store', $order->id), $checkout)->assertSessionHasErrors('items');
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(0, (int) $this->variant->fresh()->stock);
        $this->assertSame(0, InventoryMovement::query()->count());
    }

    public function test_submitting_checkout_again_does_not_process_order_twice(): void
    {
        $order = $this->pendingOrder($this->user, true);
        $checkout = [
            'name' => 'John Doe', 'phone' => '123456789', 'email' => 'john@example.com',
            'shipping_address' => '123 Street', 'same_as_shipping' => '1', 'payment_method' => 'cod',
        ];
        $this->actingAs($this->user)->post(route('user.checkout.store', $order->id), $checkout)
            ->assertRedirect(route('user.orders'));
        $this->post(route('user.checkout.store', $order->id), $checkout)->assertStatus(409);
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame('processing', $order->fresh()->status);
        $this->assertSame(9, (int) $this->variant->fresh()->stock);
        $this->assertSame(1, InventoryMovement::query()->where('reference_id', $order->id)->count());
    }

    public function test_two_carts_cannot_checkout_the_last_variant_unit(): void
    {
        $this->variant->update(['stock' => 1]);
        $firstOrder = $this->pendingOrder($this->user, true);
        $secondOrder = $this->pendingOrder(User::factory()->create(['role' => 'user']), true);
        $checkout = [
            'name' => 'Customer', 'phone' => '123456789', 'email' => 'customer@example.com',
            'shipping_address' => '123 Street', 'same_as_shipping' => '1', 'payment_method' => 'cod',
        ];

        $this->actingAs($this->user)->post(route('user.checkout.store', $firstOrder->id), $checkout)
            ->assertRedirect(route('user.orders'));
        $this->actingAs($secondOrder->user)->post(route('user.checkout.store', $secondOrder->id), $checkout)
            ->assertSessionHasErrors('items');

        $this->assertSame('processing', $firstOrder->fresh()->status);
        $this->assertSame('pending', $secondOrder->fresh()->status);
        $this->assertSame(0, (int) $this->variant->fresh()->stock);
        $this->assertSame(1, InventoryMovement::query()->where('variant_id', $this->variant->id)->count());
    }
}
