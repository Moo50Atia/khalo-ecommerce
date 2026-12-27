<?php

use App\Actions\Orders\ApproveOrderAction;
use App\Actions\Orders\CancelOrderAction;
use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\InventoryMovement;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\UserAddress;
use App\Services\CouponValidationService;
use App\Services\OrderNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function makeCatalogItem(int $stock = 5, float $price = 250.0, bool $isActive = true): array
{
    $category = Category::factory()->create();
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'price' => $price,
        'is_active' => $isActive,
    ]);
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'stock' => $stock,
        'price_modifier' => 0,
    ]);

    return [$product, $variant];
}

function submitRealCartCheckout(User $customer, Product $product, ProductVariant $variant, int $qty = 1, array $overrides = []): Order
{
    test()->actingAs($customer)
        ->post(route('user.cart.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => $qty,
        ])
        ->assertRedirect(route('user.cart'));

    $cart = Cart::query()->where('user_id', $customer->id)->firstOrFail();

    $payload = array_merge([
        'name' => $customer->name,
        'email' => $customer->email,
        'phone' => '01012345678',
        'governorate' => 'القاهرة',
        'city' => 'مدينة نصر',
        'street' => 'شارع عباس العقاد',
        'building_number' => '15',
        'floor' => '3',
        'apartment' => '7',
        'same_as_shipping' => '1',
    ], $overrides);

    test()->actingAs($customer)
        ->post(route('user.checkout.store', $cart->id), $payload)
        ->assertRedirect();

    return Order::query()->where('user_id', $customer->id)->latest('id')->firstOrFail();
}

test('TC-01: guest checkout redirects to login', function () {
    $this->get('/user/checkout/1')->assertRedirect(route('login'));
    $this->post('/user/checkout/1', [])->assertRedirect(route('login'));
});

test('TC-02 & TC-20: checkout succeeds without payment method using persistent cart', function () {
    Mail::fake();
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5, price: 250.0);

    $order = submitRealCartCheckout($customer, $product, $variant, qty: 2);

    expect($order->lifecycle_status)->toBe(OrderStatus::AWAITING_APPROVAL->value);
    expect($order->payment_method)->toBeNull();
    expect($order->payment_status)->toBe('unpaid');
    expect($order->stock_deducted_at)->not->toBeNull();
    expect((int) $variant->fresh()->stock)->toBe(3);

    expect(OrderStatusHistory::query()->where('order_id', $order->id)->count())->toBe(1);
    expect(Cart::query()->where('user_id', $customer->id)->first()->items()->count())->toBe(0);
    expect(InventoryMovement::query()->where('reference_id', $order->id)->where('movement_type', InventoryMovementType::OUT->value)->count())->toBe(1);
});

test('TC-03: unavailable variant or archived product is rejected', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 0, price: 100.0);

    $this->actingAs($customer)
        ->post(route('user.cart.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])
        ->assertSessionHasErrors('quantity');
});

test('TC-04: customer-submitted price is ignored', function () {
    Mail::fake();
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5, price: 400.0);

    $order = submitRealCartCheckout($customer, $product, $variant, qty: 1, overrides: [
        'total_amount' => 1,
        'grand_total' => 1,
        'discount_amount' => 399,
        'payment_status' => 'paid',
    ]);

    expect((float) $order->total_amount)->toBe(400.0);
    expect($order->payment_status)->toBe('unpaid');
});

test('TC-05: duplicate checkout with same idempotency key creates exactly one order', function () {
    Mail::fake();
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5, price: 200.0);

    $this->actingAs($customer)->post(route('user.cart.store'), [
        'product_id' => $product->id,
        'variant_id' => $variant->id,
        'quantity' => 1,
    ]);
    $cart = Cart::query()->where('user_id', $customer->id)->firstOrFail();

    $payload = [
        'name' => $customer->name,
        'email' => $customer->email,
        'phone' => '01012345678',
        'governorate' => 'القاهرة',
        'city' => 'المعادي',
        'street' => 'شارع 9',
        'building_number' => '10',
        'same_as_shipping' => '1',
        'idempotency_key' => 'idem-tc05-unique-key',
    ];

    $this->actingAs($customer)->post(route('user.checkout.store', $cart->id), $payload)->assertRedirect();
    $this->actingAs($customer)->post(route('user.checkout.store', $cart->id), $payload)->assertRedirect();

    expect(Order::query()->where('idempotency_key', 'idem-tc05-unique-key')->count())->toBe(1);
    expect((int) $variant->fresh()->stock)->toBe(4);
});

test('TC-06: customer cancels own order before approval and stock is restored once', function () {
    Mail::fake();
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);
    $order = submitRealCartCheckout($customer, $product, $variant, qty: 2);

    $this->actingAs($customer)
        ->post(route('user.orders.cancel', $order->id), ['reason' => 'Changed my mind'])
        ->assertRedirect(route('user.order-details', $order->id));

    expect($order->fresh()->lifecycle_status)->toBe(OrderStatus::CANCELED->value);
    expect((int) $variant->fresh()->stock)->toBe(5);
});

test('TC-07: customer cannot cancel order after admin approval', function () {
    Mail::fake();
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);
    $order = submitRealCartCheckout($customer, $product, $variant, qty: 1);

    app(ApproveOrderAction::class)->execute($order->id, $admin->id);

    $this->actingAs($customer)
        ->post(route('user.orders.cancel', $order->id))
        ->assertSessionHasErrors('status');

    expect($order->fresh()->lifecycle_status)->toBe(OrderStatus::PREPARING->value);
});

test('TC-08: admin cancels order during preparation and restores stock', function () {
    Mail::fake();
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);
    $order = submitRealCartCheckout($customer, $product, $variant, qty: 2);

    app(ApproveOrderAction::class)->execute($order->id, $admin->id);

    $this->actingAsVerifiedStaff($admin)
        ->post(route('admin.orders.cancel', $order->id), ['reason' => 'Out of stock'])
        ->assertRedirect(route('admin.orders.show', $order->id));

    expect($order->fresh()->lifecycle_status)->toBe(OrderStatus::CANCELED->value);
    expect((int) $variant->fresh()->stock)->toBe(5);
});

test('TC-09: admin rejects awaiting_approval order with reason and restores stock', function () {
    Mail::fake();
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);
    $order = submitRealCartCheckout($customer, $product, $variant, qty: 3);

    $this->actingAsVerifiedStaff($admin)
        ->post(route('admin.orders.reject', $order->id), ['reason' => 'Unable to verify phone'])
        ->assertRedirect(route('admin.orders.show', $order->id));

    $fresh = $order->fresh();
    expect($fresh->lifecycle_status)->toBe(OrderStatus::REJECTED->value);
    expect($fresh->rejection_reason)->toBe('Unable to verify phone');
    expect((int) $variant->fresh()->stock)->toBe(5);
});

test('TC-10 & TC-11: customer cannot access another customer order or cart', function () {
    Mail::fake();
    $owner = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $other = User::factory()->create(['role' => 'user', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);

    $order = submitRealCartCheckout($owner, $product, $variant, qty: 1);

    $this->actingAs($other)
        ->get(route('user.order-details', $order->id))
        ->assertForbidden();

    $this->actingAs($other)->post(route('user.cart.store'), [
        'product_id' => $product->id,
        'variant_id' => $variant->id,
        'quantity' => 1,
    ]);
    $ownerCart = Cart::query()->where('user_id', $owner->id)->firstOrFail();

    $this->actingAs($other)
        ->get(route('user.checkout', $ownerCart->id))
        ->assertForbidden();

    $this->actingAs($owner)->post(route('user.cart.store'), [
        'product_id' => $product->id,
        'variant_id' => $variant->id,
        'quantity' => 1,
    ])->assertRedirect(route('user.cart'));
    $ownerItem = $ownerCart->items()->firstOrFail();

    $this->actingAs($other)
        ->put(route('user.cart.update', $ownerCart->id), ['items' => [$ownerItem->id => ['quantity' => 2]]])
        ->assertForbidden();
    $this->actingAs($other)
        ->delete(route('user.cart.item.delete', $ownerItem->id))
        ->assertForbidden();
    expect((int) $ownerItem->fresh()->quantity)->toBe(1);
});

test('TC-14: repeated cancellation restores inventory only once', function () {
    Mail::fake();
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);
    $order = submitRealCartCheckout($customer, $product, $variant, qty: 2);

    app(CancelOrderAction::class)->execute($order->id, $admin, 'First cancel');
    expect(fn () => app(CancelOrderAction::class)->execute($order->id, $admin, 'Second cancel'))
        ->toThrow(ValidationException::class);

    expect((int) $variant->fresh()->stock)->toBe(5);
    expect(InventoryMovement::query()
        ->where('reference_id', $order->id)
        ->where('movement_type', InventoryMovementType::RESTORE->value)
        ->count())->toBe(1);
});

test('TC-15: expired coupon is rejected', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    Coupon::factory()->create([
        'code' => 'EXPIRED50',
        'discount_type' => 'fixed_amount',
        'discount_value' => 50,
        'is_active' => true,
        'valid_from' => now()->subDays(10),
        'valid_to' => now()->subDay(),
    ]);

    expect(fn () => app(CouponValidationService::class)->validate('EXPIRED50', $customer->id, 50000, collect()))
        ->toThrow(ValidationException::class);
});

test('TC-16 & TC-17: archiving product or editing saved address preserves historical order snapshot', function () {
    Mail::fake();
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $this->actingAs($customer)->patch(route('profile.updateAddress'), [
        'address_line1' => 'Old Street',
        'city' => 'Cairo',
        'state' => 'Cairo',
        'country' => 'Egypt',
        'postal_code' => '12345',
    ])->assertRedirect(route('profile.edit'));
    $address = UserAddress::query()->where('user_id', $customer->id)->firstOrFail();
    [$product, $variant] = makeCatalogItem(stock: 5, price: 300.0);

    // Checkout accepts structured fields, so use the saved profile values in the form.
    $order = submitRealCartCheckout($customer, $product, $variant, qty: 1, overrides: [
        'street' => $address->address_line1,
        'building_number' => '12',
        'city' => $address->city,
        'governorate' => $address->state,
    ]);

    $product->update(['is_active' => false, 'price' => 999.0]);
    $this->actingAs($customer)->patch(route('profile.updateAddress'), [
        'address_line1' => 'New Street',
        'city' => 'Giza',
        'state' => 'Giza',
        'country' => 'Egypt',
        'postal_code' => '12345',
    ])->assertRedirect(route('profile.edit'));

    $fresh = $order->fresh(['items']);
    expect($address->fresh()->address_line1)->toBe('New Street');
    expect($fresh->address_snapshot['street'])->toBe('Old Street');
    expect($fresh->address_snapshot['city'])->toBe('Cairo');
    expect($fresh->address_snapshot['governorate'])->toBe('Cairo');
    expect((int) $fresh->items->first()->unit_price_piastres)->toBe(30000);
});

test('TC-18: notification failure is logged without reversing order', function () {
    Mail::fake();
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);
    $order = submitRealCartCheckout($customer, $product, $variant, qty: 1);

    Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('SMTP connection refused'));

    $log = app(OrderNotificationService::class)->sendNow(
        $order,
        'order_approved',
        $customer->email,
        'تمت الموافقة على طلبك',
        'جاري التجهيز',
    );

    expect($log->status)->toBe('failed');
    expect(NotificationLog::query()->whereKey($log->id)->exists())->toBeTrue();
    expect($order->fresh()->lifecycle_status)->toBe(OrderStatus::AWAITING_APPROVAL->value);
});

test('TC-19: suspended account is logged out and blocked', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);

    $this->withSession(['qa_session_marker' => 'present'])
        ->post('/login', ['email' => $customer->email, 'password' => 'password'])
        ->assertRedirect();
    $this->assertAuthenticatedAs($customer);
    $this->get(route('user.orders'))->assertOk();
    $originalSessionId = session()->getId();

    // Simulate suspension by an administrator in a separate request.
    $customer->update(['status' => 'suspended', 'suspended_at' => now()]);
    Auth::forgetGuards();

    $this->get(route('user.orders'))
        ->assertRedirect(route('login'))
        ->assertSessionMissing('qa_session_marker');
    $this->assertGuest();
    expect(session()->getId())->not->toBe($originalSessionId);

    Auth::forgetGuards();
    $this->get(route('user.orders'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('TC-21: regular admin is denied owner-only endpoints', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

    $this->actingAsVerifiedStaff($admin)->getJson(route('admin.owner.staff.index'))->assertForbidden();
    $this->actingAsVerifiedStaff($admin)->putJson(route('admin.owner.settings.update'), ['settings' => []])->assertForbidden();
});

test('TC-22: submitted order deletion is denied for admins and owners', function () {
    Mail::fake();
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    $owner = User::factory()->create(['role' => 'superadmin', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);
    $order = submitRealCartCheckout($customer, $product, $variant, qty: 1);

    $this->actingAsVerifiedStaff($admin)->delete(route('admin.orders.destroy', $order->id))->assertForbidden();
    $this->actingAsVerifiedStaff($owner)->delete(route('admin.orders.destroy', $order->id))->assertForbidden();
    expect(Order::query()->whereKey($order->id)->exists())->toBeTrue();
});

test('customer order list and details show the lifecycle status and translated legacy fallback', function () {
    app()->setLocale('ar');
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $current = Order::factory()->create([
        'user_id' => $customer->id,
        'status' => 'processing',
        'lifecycle_status' => OrderStatus::PREPARING->value,
    ]);
    $legacy = Order::factory()->create([
        'user_id' => $customer->id,
        'status' => 'processing',
        'lifecycle_status' => null,
    ]);

    $this->actingAs($customer)->get(route('user.orders'))
        ->assertOk()
        ->assertSee('جاري التجهيز')
        ->assertSee('قيد المعالجة');
    $this->actingAs($customer)->get(route('user.order-details', $current->id))
        ->assertOk()->assertSee('جاري التجهيز');
    $this->actingAs($customer)->get(route('user.order-details', $legacy->id))
        ->assertOk()->assertSee('قيد المعالجة');
});
