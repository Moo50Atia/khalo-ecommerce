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
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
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

function makeAwaitingApprovalOrder(User $customer, Product $product, ProductVariant $variant, int $qty = 2): Order
{
    $variant->decrement('stock', $qty);

    $order = Order::factory()->create([
        'user_id' => $customer->id,
        'status' => 'pending',
        'lifecycle_status' => OrderStatus::AWAITING_APPROVAL->value,
        'total_amount' => (float) $product->price * $qty,
        'stock_deducted_at' => now(),
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'variant_id' => $variant->id,
        'quantity' => $qty,
        'price' => $product->price,
    ]);

    return $order;
}

test('TC-01: guest attempting checkout is redirected to login', function () {
    $this->get(route('user.checkout', 1))->assertRedirect(route('login'));
});

test('TC-06 & TC-14: customer cancels before approval and repeated cancellation restores stock only once', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 10);
    $order = makeAwaitingApprovalOrder($customer, $product, $variant, qty: 2);

    expect($variant->fresh()->stock)->toBe(8);

    $this->actingAs($customer)
        ->post(route('user.orders.cancel', $order->id), ['reason' => 'Changed my mind'])
        ->assertRedirect(route('user.order-details', $order->id));

    expect($order->fresh()->lifecycle_status)->toBe(OrderStatus::CANCELED->value);
    expect($variant->fresh()->stock)->toBe(10);
    expect($order->fresh()->stock_restored_at)->not->toBeNull();

    // Repeat cancellation must fail and never double-restore stock
    expect(fn () => app(CancelOrderAction::class)->execute($order->id, $customer, 'Second attempt'))
        ->toThrow(ValidationException::class);
    expect($variant->fresh()->stock)->toBe(10);
    expect(InventoryMovement::query()->where('reference_id', $order->id)->where('movement_type', 'restore')->count())->toBe(1);
});

test('TC-07: customer cannot cancel order after admin approval', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);
    $order = makeAwaitingApprovalOrder($customer, $product, $variant, qty: 1);

    app(ApproveOrderAction::class)->execute($order->id, $admin->id);
    expect($order->fresh()->lifecycle_status)->toBe(OrderStatus::PREPARING->value);

    expect(fn () => app(CancelOrderAction::class)->execute($order->id, $customer))
        ->toThrow(ValidationException::class);

    expect($order->fresh()->lifecycle_status)->toBe(OrderStatus::PREPARING->value);
    expect($variant->fresh()->stock)->toBe(4);
});

test('TC-08: admin can cancel order during preparation and stock restores once', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);
    $order = makeAwaitingApprovalOrder($customer, $product, $variant, qty: 2);

    app(ApproveOrderAction::class)->execute($order->id, $admin->id);
    app(CancelOrderAction::class)->execute($order->id, $admin, 'Out of stock in warehouse');

    expect($order->fresh()->lifecycle_status)->toBe(OrderStatus::CANCELED->value);
    expect($variant->fresh()->stock)->toBe(5);
});

test('TC-09: admin rejects submitted order and restores stock', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 6);
    $order = makeAwaitingApprovalOrder($customer, $product, $variant, qty: 3);

    app(RejectOrderAction::class)->execute($order->id, $admin->id, 'Invalid address');

    expect($order->fresh()->lifecycle_status)->toBe(OrderStatus::REJECTED->value);
    expect($variant->fresh()->stock)->toBe(6);
});

test('TC-12: approval fails cleanly when order was already canceled', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);
    $order = makeAwaitingApprovalOrder($customer, $product, $variant, qty: 1);

    app(CancelOrderAction::class)->execute($order->id, $customer);

    expect(fn () => app(ApproveOrderAction::class)->execute($order->id, $admin->id))
        ->toThrow(ValidationException::class);

    expect($order->fresh()->lifecycle_status)->toBe(OrderStatus::CANCELED->value);
    expect($variant->fresh()->stock)->toBe(5);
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

test('TC-18: notification delivery failure is logged without reversing order', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    [$product, $variant] = makeCatalogItem(stock: 5);
    $order = makeAwaitingApprovalOrder($customer, $product, $variant, qty: 1);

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

test('TC-21: regular admin is denied access to owner-only endpoints', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    $owner = User::factory()->create(['role' => 'superadmin', 'status' => 'active']);

    $this->actingAs($admin)->getJson(route('admin.owner.staff.index'))->assertForbidden();
    $this->actingAs($admin)->getJson(route('admin.owner.settings.index'))->assertForbidden();

    $this->actingAs($owner)->getJson(route('admin.owner.staff.index'))->assertOk();
    $this->actingAs($owner)->getJson(route('admin.owner.settings.index'))->assertOk();
});
