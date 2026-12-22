<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Services\OrderNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApproveOrderAction
{
    public function __construct(
        protected OrderNotificationService $notifications,
    ) {}

    public function execute(int $orderId, int $adminId, ?string $notes = null): Order
    {
        $order = DB::transaction(function () use ($orderId, $adminId, $notes): Order {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();

            $currentStatus = $order->lifecycle_status ?? $order->status;
            if ($currentStatus !== OrderStatus::AWAITING_APPROVAL->value) {
                throw ValidationException::withMessages([
                    'status' => __('orders.messages.cannot_approve_canceled'),
                ]);
            }

            $order->skipObserverHistory = true;
            $order->forceFill([
                'status' => OrderStatus::PROCESSING->value,
                'lifecycle_status' => OrderStatus::PREPARING->value,
                'approved_at' => now(),
                'approved_by' => $adminId,
            ])->save();

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => $currentStatus,
                'to_status' => OrderStatus::PREPARING->value,
                'changed_by' => $adminId,
                'notes' => $notes ?? 'Order approved by administrator',
            ]);

            return $order->loadMissing('user');
        }, 3);

        if ($order->user?->email) {
            $this->notifications->dispatchAfterCommit(
                $order,
                'order_approved',
                $order->user->email,
                'تمت الموافقة على طلبك',
                'تمت مراجعة طلبك والموافقة عليه وبدأ تجهيزه الآن.',
            );
        }

        return $order;
    }
}
