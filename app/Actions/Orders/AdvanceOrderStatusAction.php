<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Services\OrderNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdvanceOrderStatusAction
{
    private const ALLOWED_TRANSITIONS = [
        'preparing' => ['ready_for_delivery'],
        'ready_for_delivery' => ['shipped'],
        'shipped' => ['delivered'],
    ];

    public function __construct(
        protected OrderNotificationService $notifications,
    ) {}

    public function execute(int $orderId, OrderStatus $targetStatus, int $adminId, ?string $notes = null): Order
    {
        $order = DB::transaction(function () use ($orderId, $targetStatus, $adminId, $notes): Order {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();

            $currentStatus = (string) ($order->lifecycle_status ?? $order->status);
            $allowed = self::ALLOWED_TRANSITIONS[$currentStatus] ?? [];

            if (! in_array($targetStatus->value, $allowed, true)) {
                throw ValidationException::withMessages([
                    'status' => 'انتقال حالة الطلب غير مسموح به.',
                ]);
            }

            $legacyStatus = match ($targetStatus) {
                OrderStatus::SHIPPED => OrderStatus::SHIPPED->value,
                OrderStatus::DELIVERED => OrderStatus::DELIVERED->value,
                default => OrderStatus::PROCESSING->value,
            };

            $order->skipObserverHistory = true;
            $order->forceFill([
                'status' => $legacyStatus,
                'lifecycle_status' => $targetStatus->value,
            ])->save();

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => $currentStatus,
                'to_status' => $targetStatus->value,
                'changed_by' => $adminId,
                'notes' => $notes ?? 'Status updated by administrator',
            ]);

            return $order->loadMissing('user');
        }, 3);

        if ($order->user?->email) {
            $this->notifications->dispatchAfterCommit(
                $order,
                'order_'.$targetStatus->value,
                $order->user->email,
                $targetStatus->label(),
                'تم تحديث حالة طلبك إلى: '.$targetStatus->label(),
            );
        }

        return $order;
    }
}
