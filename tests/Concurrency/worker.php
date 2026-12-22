<?php

declare(strict_types=1);

use App\Actions\Checkout\SubmitOrderAction;
use App\Actions\Orders\ApproveOrderAction;
use App\Actions\Orders\CancelOrderAction;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$mode = $argv[1] ?? '';
$payload = json_decode($argv[2] ?? '{}', true, 512, JSON_THROW_ON_ERROR);

try {
    if ($mode === 'approve') {
        $order = app(ApproveOrderAction::class)->execute((int) $payload['order_id'], (int) $payload['admin_id']);
        echo json_encode(['ok' => true, 'status' => $order->lifecycle_status]).PHP_EOL;
    } elseif ($mode === 'cancel') {
        $actor = User::query()->findOrFail((int) $payload['user_id']);
        $order = app(CancelOrderAction::class)->execute((int) $payload['order_id'], $actor, 'Concurrent cancel');
        echo json_encode(['ok' => true, 'status' => $order->lifecycle_status]).PHP_EOL;
    } elseif ($mode === 'checkout') {
        $order = app(SubmitOrderAction::class)->executeFromCart(
            (int) $payload['cart_id'],
            (int) $payload['user_id'],
            $payload['validated'],
        );
        echo json_encode(['ok' => true, 'order_id' => $order->id]).PHP_EOL;
    } else {
        throw new InvalidArgumentException("Unknown mode: {$mode}");
    }
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]).PHP_EOL;
    exit(0);
}
