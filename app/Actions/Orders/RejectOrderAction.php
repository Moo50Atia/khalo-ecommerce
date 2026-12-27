<?php

namespace App\Actions\Orders;

use App\Actions\Inventory\RestoreOrderStockAction;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Services\CouponValidationService;
use App\Services\OrderNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RejectOrderAction
{
    public function __construct(
        protected RestoreOrderStockAction $restoreStock,
        protected CouponValidationService $coupons,
        protected OrderNotificationService $notifications,
    ) {}

    public function execute(int $orderId, int $adminId, string $reason): Order
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw ValidationException::withMessages(['reason' => 'سبب رفض الطلب مطلوب.']);
        }

        $order = DB::transaction(function () use ($orderId, $adminId, $trimmedReason): Order {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();

            $currentStatus = $order->lifecycle_status ?? $order->status;
            if ($currentStatus !== OrderStatus::AWAITING_APPROVAL->value) {
                throw ValidationException::withMessages([
                    'status' => 'لا يمكن رفض الطلب في حالته الحالية.',
                ]);
            }

            $order->skipObserverHistory = true;
            $order->forceFill([
                'status' => OrderStatus::CANCELED->value,
                'lifecycle_status' => OrderStatus::REJECTED->value,
                'rejected_at' => now(),
                'rejected_by' => $adminId,
                'rejection_reason' => $trimmedReason,
            ])->save();

            $this->restoreStock->execute($order, $adminId, 'Order rejected: '.$trimmedReason);
            $this->coupons->releaseForOrder($order);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => $currentStatus,
                'to_status' => OrderStatus::REJECTED->value,
                'changed_by' => $adminId,
                'notes' => $trimmedReason,
            ]);

            return $order->loadMissing('user');
        }, 3);

        if ($order->user?->email) {
            $this->notifications->dispatchAfterCommit(
                $order,
                'order_rejected',
                $order->user->email,
                'تم رفض طلبك',
                'تم رفض الطلب وإعادة الكمية إلى المخزون. السبب: '.$trimmedReason,
            );
        }

        return $order;
    }
}
