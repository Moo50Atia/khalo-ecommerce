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
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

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
        $exitCode = proc_close($proc);
        $decoded = json_decode(trim((string) $stdout), true);
        if (! is_array($decoded)) {
            $decoded = ['ok' => false, 'exception' => 'WorkerBootError', 'error' => $stderr ?: $stdout];
        }
        $decoded['exit_code'] = $exitCode;
        $results[$idx] = $decoded;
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

    Auth::onceUsingId($customer->id);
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

    $pids = array_column($results, 'pid');
    expect($pids)->toHaveCount(2)
        ->and($pids[0])->toBeInt()
        ->and($pids[1])->toBeInt()
        ->and($pids[0])->not->toBe($pids[1]);
    expect(array_column($results, 'exit_code'))->toBe([0, 0]);

    $successes = array_values(array_filter($results, fn (array $r) => ($r['ok'] ?? false) === true));
    $failures = array_values(array_filter($results, fn (array $r) => ($r['ok'] ?? false) === false));
    expect($successes)->toHaveCount(1);
    expect($failures)->toHaveCount(1);
    expect($failures[0]['exception'] ?? null)->toBe(ValidationException::class);

    $fresh = $order->fresh();
    expect($fresh->lifecycle_status)->toBeIn([OrderStatus::PREPARING->value, OrderStatus::CANCELED->value]);
    expect((int) $variant->fresh()->stock)->toBe($fresh->lifecycle_status === OrderStatus::CANCELED->value ? 5 : 3);
    expect(OrderStatusHistory::query()->where('order_id', $order->id)->count())->toBe(2);

    $expectedFailure = $fresh->lifecycle_status === OrderStatus::PREPARING->value
        ? __('orders.messages.cannot_cancel_after_approval')
        : __('orders.messages.cannot_approve_canceled');
    expect($failures[0]['error'] ?? '')->toBe($expectedFailure);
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

    $pids = array_column($results, 'pid');
    expect($pids)->toHaveCount(2)
        ->and($pids[0])->toBeInt()
        ->and($pids[1])->toBeInt()
        ->and($pids[0])->not->toBe($pids[1]);
    expect(array_column($results, 'exit_code'))->toBe([0, 0]);

    $successes = array_values(array_filter($results, fn (array $r) => ($r['ok'] ?? false) === true));
    $failures = array_values(array_filter($results, fn (array $r) => ($r['ok'] ?? false) === false));
    expect($successes)->toHaveCount(1);
    expect($failures)->toHaveCount(1);
    expect($failures[0]['exception'] ?? null)->toBe(ValidationException::class);
    expect($failures[0]['error'] ?? '')->toBe('أحد عناصر السلة غير متاح بالكمية المطلوبة.');

    expect((int) $variant->fresh()->stock)->toBe(0);
    expect(Order::query()->where('lifecycle_status', OrderStatus::AWAITING_APPROVAL->value)->whereIn('user_id', [$c1->id, $c2->id])->count())->toBe(1);
});
