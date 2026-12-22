<?php

use App\Actions\Cart\AddToCartAction;
use App\Actions\Checkout\SubmitOrderAction;
use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;

beforeEach(function (): void {
    if (! env('RUN_MYSQL_CONCURRENCY') || config('database.default') !== 'mysql') {
        $this->markTestSkipped('Set RUN_MYSQL_CONCURRENCY=1 with an isolated MySQL database to run genuine row-locking concurrency tests.');
    }
});

function runParallelWorkers(array $commands): array
{
    $procs = [];
    $pipes = [];
    foreach ($commands as $idx => $cmd) {
        $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $procs[$idx] = proc_open($cmd, $descriptors, $pipes[$idx]);
    }

    $results = [];
    foreach ($procs as $idx => $proc) {
        $stdout = stream_get_contents($pipes[$idx][1]);
        $stderr = stream_get_contents($pipes[$idx][2]);
        fclose($pipes[$idx][1]);
        fclose($pipes[$idx][2]);
        proc_close($proc);
        $results[$idx] = json_decode(trim((string) $stdout), true) ?? ['ok' => false, 'error' => $stderr ?: $stdout];
    }

    return $results;
}

test('TC-12: simultaneous customer cancel and admin approve yield exactly one valid outcome', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    $category = Category::factory()->create();
    $product = Product::factory()->create(['category_id' => $category->id, 'price' => 250, 'is_active' => true]);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 5]);

    $cart = app(AddToCartAction::class)->execute($customer->id, [
        'product_id' => $product->id,
        'variant_id' => $variant->id,
        'quantity' => 2,
    ]);

    $order = app(SubmitOrderAction::class)->executeFromCart($cart->id, $customer->id, [
        'name' => $customer->name,
        'email' => $customer->email,
        'phone' => '01012345678',
        'governorate' => 'القاهرة',
        'city' => 'مدينة نصر',
        'street' => 'شارع النصر',
        'building_number' => '1',
        'shipping_address' => 'شارع النصر',
    ]);

    $worker = escapeshellarg(base_path('tests/Concurrency/worker.php'));
    $php = escapeshellarg(PHP_BINARY);

    $results = runParallelWorkers([
        "{$php} {$worker} approve ".escapeshellarg(json_encode(['order_id' => $order->id, 'admin_id' => $admin->id])),
        "{$php} {$worker} cancel ".escapeshellarg(json_encode(['order_id' => $order->id, 'user_id' => $customer->id])),
    ]);

    $successes = array_filter($results, fn (array $r) => ($r['ok'] ?? false) === true);
    expect($successes)->toHaveCount(1);

    $fresh = $order->fresh();
    expect($fresh->lifecycle_status)->toBeIn([OrderStatus::PREPARING->value, OrderStatus::CANCELED->value]);
    expect((int) $variant->fresh()->stock)->toBe($fresh->lifecycle_status === OrderStatus::CANCELED->value ? 5 : 3);
    expect(OrderStatusHistory::query()->where('order_id', $order->id)->count())->toBe(2);
});

test('TC-13: two customers buying the last available unit simultaneously produce exactly one order', function () {
    $c1 = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $c2 = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $category = Category::factory()->create();
    $product = Product::factory()->create(['category_id' => $category->id, 'price' => 500, 'is_active' => true]);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 1]);

    $cart1 = app(AddToCartAction::class)->execute($c1->id, ['product_id' => $product->id, 'variant_id' => $variant->id, 'quantity' => 1]);
    $cart2 = app(AddToCartAction::class)->execute($c2->id, ['product_id' => $product->id, 'variant_id' => $variant->id, 'quantity' => 1]);

    $worker = escapeshellarg(base_path('tests/Concurrency/worker.php'));
    $php = escapeshellarg(PHP_BINARY);

    $baseAddress = [
        'phone' => '01012345678',
        'governorate' => 'القاهرة',
        'city' => 'المعادي',
        'street' => 'شارع 9',
        'building_number' => '12',
        'shipping_address' => 'شارع 9، المعادي',
    ];

    $results = runParallelWorkers([
        "{$php} {$worker} checkout ".escapeshellarg(json_encode(['cart_id' => $cart1->id, 'user_id' => $c1->id, 'validated' => array_merge($baseAddress, ['name' => $c1->name, 'email' => $c1->email])])),
        "{$php} {$worker} checkout ".escapeshellarg(json_encode(['cart_id' => $cart2->id, 'user_id' => $c2->id, 'validated' => array_merge($baseAddress, ['name' => $c2->name, 'email' => $c2->email])])),
    ]);

    $successes = array_filter($results, fn (array $r) => ($r['ok'] ?? false) === true);
    expect($successes)->toHaveCount(1);
    expect((int) $variant->fresh()->stock)->toBe(0);
    expect(Order::query()->where('lifecycle_status', OrderStatus::AWAITING_APPROVAL->value)->whereIn('user_id', [$c1->id, $c2->id])->count())->toBe(1);
});
