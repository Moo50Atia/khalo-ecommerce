<?php

use App\Actions\Orders\ApproveOrderAction;
use App\Actions\Orders\CancelOrderAction;
use App\Actions\Orders\RejectOrderAction;
use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\InventoryMovement;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\UserAddress;
use App\Services\CouponValidationService;
use App\Services\OrderNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function makeCatalogItem(int $stock = 10, float $price = 450): array
{
    $category = Category::factory()->create();
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'vendor_id' => null,
        'price' => $price,
        'is_active' => true,
    ]);
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'price_modifier' => 0,
        'stock' => $stock,
    ]);

    return [$product, $variant];
}

function submitRealCheckout(User $customer, Product $product, ProductVariant $variant, int $qty = 1, array $overrides = []): Order
{
    test()->actingAs($customer)->post(route('user.cart.store'), [
        'product_id' => $product->id,
        'variant_id' => $variant->id,
        'quantity' => $qty,
    ])->assertRedirect(route('user.cart'));

    $cartOrder = Order::query()->where('user_id', $customer->id)->where('status', 'pending')->latest('id')->firstOrFail();

    $payload = array_merge([
        'name' => 'أحمد علي',
        'email' => $customer->email,
        'phone' => '01012345678',
        'shipping_address' => 'شارع التحرير، وسط البلد، القاهرة',
        'governorate' => 'القاهرة',
        'city' => 'وسط البلد',
        'same_as_shipping' => true,
    ], $overrides);

    test()->actingAs($customer)->post(route('user.checkout.store', $cartOrder->id), $payload)
        ->assertRedirect(route('user.orders'));

    return $cartOrder->fresh();
}

test('TC-01: guest attempting checkout is redirected to login', function () {
    $this->get(route('user.checkout', 1))->assertRedirect(route('login'));
});

test('TC-02 & TC-20: real checkout without payment method creates awaiting_approval order and deducts stock once', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 10, price: 450);

    $order = submitRealCheckout($customer, $product, $variant, qty: 2);

    expect($order->lifecycle_status)->toBe(OrderStatus::AWAITING_APPROVAL->value);
    expect($order->payment_method)->toBeNull();
    expect($order->payment_status)->toBe('unpaid');
    expect($order->stock_deducted_at)->not->toBeNull();
    expect($order->total_amount)->toBe(900.0);
    expect($variant->fresh()->stock)->toBe(8);
    expect(OrderStatusHistory::query()->where('order_id', $order->id)->where('to_status', 'awaiting_approval')->count())->toBe(1);
});

test('TC-03: unavailable variant purchase is rejected', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 0);

    $this->actingAs($customer)->post(route('user.cart.store'), [
        'product_id' => $product->id,
        'variant_id' => $variant->id,
        'quantity' => 1,
    ])->assertSessionHasErrors('quantity');
});

test('TC-04: client submitted price manipulation is ignored', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5, price: 500);

    $this->actingAs($customer)->post(route('user.cart.store'), [
        'product_id' => $product->id,
        'variant_id' => $variant->id,
        'quantity' => 1,
        'price' => 1,
    ])->assertRedirect(route('user.cart'));

    $item = OrderItem::query()->latest('id')->firstOrFail();
    expect((float) $item->price)->toBe(500.0);
});

test('TC-05: submitting checkout twice creates only one submitted order', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5, price: 200);

    $order = submitRealCheckout($customer, $product, $variant, qty: 1);

    $this->actingAs($customer)->post(route('user.checkout.store', $order->id), [
        'name' => 'أحمد علي',
        'email' => $customer->email,
        'phone' => '01012345678',
        'shipping_address' => 'شارع التحرير، القاهرة',
        'same_as_shipping' => true,
    ])->assertStatus(409);

    expect($variant->fresh()->stock)->toBe(4);
    expect(InventoryMovement::query()->where('reference_id', $order->id)->where('movement_type', 'out')->count())->toBe(1);
});

test('TC-06 & TC-14: customer cancels before approval and repeat cancellation restores stock once', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 10);
    $order = submitRealCheckout($customer, $product, $variant, qty: 2);

    $this->actingAs($customer)
        ->post(route('user.orders.cancel', $order->id), ['reason' => 'Changed my mind'])
        ->assertRedirect(route('user.order-details', $order->id));

    expect($order->fresh()->lifecycle_status)->toBe(OrderStatus::CANCELED->value);
    expect($variant->fresh()->stock)->toBe(10);
    expect($order->fresh()->stock_restored_at)->not->toBeNull();

    expect(fn () => app(CancelOrderAction::class)->execute($order->id, $customer, 'Second attempt'))
        ->toThrow(ValidationException::class);

    expect($variant->fresh()->stock)->toBe(10);
    expect(InventoryMovement::query()->where('reference_id', $order->id)->where('movement_type', 'restore')->count())->toBe(1);
});

test('TC-07: customer cannot cancel order after admin approval', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);
    $order = submitRealCheckout($customer, $product, $variant, qty: 1);

    app(ApproveOrderAction::class)->execute($order->id, $admin->id);
    expect($order->fresh()->lifecycle_status)->toBe(OrderStatus::PREPARING->value);

    expect(fn () => app(CancelOrderAction::class)->execute($order->id, $customer))
        ->toThrow(ValidationException::class);

    expect($order->fresh()->lifecycle_status)->toBe(OrderStatus::PREPARING->value);
    expect($variant->fresh()->stock)->toBe(4);
});

test('TC-08: admin cancels during preparation and stock restores once', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);
    $order = submitRealCheckout($customer, $product, $variant, qty: 2);

    app(ApproveOrderAction::class)->execute($order->id, $admin->id);
    app(CancelOrderAction::class)->execute($order->id, $admin, 'Out of stock in warehouse');

    expect($order->fresh()->lifecycle_status)->toBe(OrderStatus::CANCELED->value);
    expect($variant->fresh()->stock)->toBe(5);
});

test('TC-09: admin rejects submitted order and restores stock', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 6);
    $order = submitRealCheckout($customer, $product, $variant, qty: 3);

    app(RejectOrderAction::class)->execute($order->id, $admin->id, 'Invalid address');

    expect($order->fresh()->lifecycle_status)->toBe(OrderStatus::REJECTED->value);
    expect($variant->fresh()->stock)->toBe(6);
});

test('TC-10: customer cannot access another customer order', function () {
    $owner = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $other = User::factory()->create(['role' => 'user', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);
    $order = submitRealCheckout($owner, $product, $variant, qty: 1);

    $this->actingAs($other)->get(route('user.order-details', $order->id))->assertForbidden();
});

test('TC-11: customer cannot modify another customer cart item', function () {
    $owner = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $other = User::factory()->create(['role' => 'user', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);

    $this->actingAs($owner)->post(route('user.cart.store'), [
        'product_id' => $product->id,
        'variant_id' => $variant->id,
        'quantity' => 1,
    ]);
    $item = OrderItem::query()->latest('id')->firstOrFail();

    $this->actingAs($other)->delete(route('user.cart.item.delete', $item->id))->assertForbidden();
});

test('TC-12: approval fails cleanly when order was already canceled', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);
    $order = submitRealCheckout($customer, $product, $variant, qty: 1);

    app(CancelOrderAction::class)->execute($order->id, $customer);

    expect(fn () => app(ApproveOrderAction::class)->execute($order->id, $admin->id))
        ->toThrow(ValidationException::class);

    expect($order->fresh()->lifecycle_status)->toBe(OrderStatus::CANCELED->value);
    expect($variant->fresh()->stock)->toBe(5);
});

test('TC-13: two customers cannot buy the last remaining unit', function () {
    $first = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $second = User::factory()->create(['role' => 'user', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 1);

    $this->actingAs($first)->post(route('user.cart.store'), [
        'product_id' => $product->id,
        'variant_id' => $variant->id,
        'quantity' => 1,
    ]);
    $firstOrder = Order::query()->where('user_id', $first->id)->firstOrFail();

    $this->actingAs($second)->post(route('user.cart.store'), [
        'product_id' => $product->id,
        'variant_id' => $variant->id,
        'quantity' => 1,
    ]);
    $secondOrder = Order::query()->where('user_id', $second->id)->firstOrFail();

    $payload = [
        'name' => 'Customer',
        'email' => 'customer@example.test',
        'phone' => '01012345678',
        'shipping_address' => '1 Main Street, Cairo',
        'same_as_shipping' => true,
    ];

    $this->actingAs($first)->post(route('user.checkout.store', $firstOrder->id), $payload)
        ->assertRedirect(route('user.orders'));
    $this->actingAs($second)->post(route('user.checkout.store', $secondOrder->id), $payload)
        ->assertSessionHasErrors('items');

    expect($variant->fresh()->stock)->toBe(0);
    expect($firstOrder->fresh()->lifecycle_status)->toBe(OrderStatus::AWAITING_APPROVAL->value);
    expect($secondOrder->fresh()->lifecycle_status)->toBeNull();
});

test('TC-15: expired coupon is rejected', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    Coupon::factory()->create([
        'code' => 'EXPIRED50',
        'discount_type' => 'fixed',
        'discount_value' => 50,
        'is_active' => true,
        'valid_from' => now()->subDays(10),
        'valid_to' => now()->subDay(),
    ]);

    expect(fn () => app(CouponValidationService::class)->validate('EXPIRED50', $customer->id, 50000, collect()))
        ->toThrow(ValidationException::class);
});

test('TC-16 & TC-17: archiving product or editing saved address preserves historical order snapshot', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $address = UserAddress::factory()->create(['user_id' => $customer->id, 'city' => 'Cairo', 'address_line1' => 'Old Street']);
    [$product, $variant] = makeCatalogItem(stock: 5, price: 300);

    $order = submitRealCheckout($customer, $product, $variant, qty: 1, [
        'shipping_address' => 'Old Street, Cairo',
    ]);

    $product->update(['is_active' => false, 'price' => 999]);
    $address->update(['address_line1' => 'New Street']);

    $fresh = $order->fresh(['items']);
    expect($fresh->address_snapshot['address'])->toBe('Old Street, Cairo');
    expect((float) $fresh->items->first()->price)->toBe(300.0);
});

test('TC-18: notification failure is logged without reversing order', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);
    $order = submitRealCheckout($customer, $product, $variant, qty: 1);

    Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('SMTP connection refused'));

    $log = app(OrderNotificationService::class)->sendNow(
        $order,
        'order_approved',
        $customer->email,
        'تمت الموافقة على طلبك',
        'جاري التجهيز',
    );

    expect($log->status)->toBe('failed');
    expect($log->error_message)->toContain('SMTP connection refused');
    expect($order->fresh()->lifecycle_status)->toBe(OrderStatus::AWAITING_APPROVAL->value);
    expect(NotificationLog::query()->where('notifiable_id', $order->id)->count())->toBe(1);
});

test('TC-19: suspended account is denied access and redirected to login', function () {
    $customer = User::factory()->create([
        'role' => 'user',
        'status' => 'suspended',
        'suspended_at' => now(),
    ]);

    $this->actingAs($customer)->get(route('user.orders'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('TC-21: regular admin is denied access to owner-only endpoints', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    $owner = User::factory()->create(['role' => 'superadmin', 'status' => 'active']);

    $this->actingAs($admin)->getJson(route('admin.owner.staff.index'))->assertForbidden();
    $this->actingAs($admin)->getJson(route('admin.owner.settings.index'))->assertForbidden();

    $this->actingAs($owner)->getJson(route('admin.owner.staff.index'))->assertOk();
    $this->actingAs($owner)->getJson(route('admin.owner.settings.index'))->assertOk();
});

test('TC-22: submitted order cannot be deleted by admin through HTTP endpoint', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);
    $order = submitRealCheckout($customer, $product, $variant, qty: 1);

    $this->actingAs($admin)->delete(route('admin.orders.destroy', $order->id))->assertForbidden();
    expect(Order::query()->whereKey($order->id)->exists())->toBeTrue();
});
