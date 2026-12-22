<?php

namespace App\Actions\Orders;

use App\Actions\Inventory\RestoreOrderStockAction;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Services\CouponValidationService;
use App\Services\OrderNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Handles both customer and administrator order cancellation inside a locked DB transaction:
 * - Customers may cancel only their own orders while in awaiting_approval (TC-06, TC-07).
 * - Admins/Owners may cancel pre-dispatch orders (awaiting_approval, preparing, ready_for_delivery) (TC-08).
 * - Overlapping approval vs. cancellation resolves cleanly via lockForUpdate() (TC-12).
 * - Stock is restored at most once via RestoreOrderStockAction (TC-14).
 */
class CancelOrderAction
{
    public function __construct(
        protected RestoreOrderStockAction $restoreStock,
        protected CouponValidationService $coupons,
        protected OrderNotificationService $notifications,
    ) {}

    public function execute(int $orderId, User $actor, ?string $reason = null): Order
    {
        $isStaff = in_array($actor->role, [UserRole::ADMIN->value, UserRole::OWNER->value], true);

        $order = DB::transaction(function () use ($orderId, $actor, $isStaff, $reason): Order {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();

            if (! $isStaff && $order->user_id !== $actor->id) {
                abort(403, 'You are not authorized to cancel this order.');
            }

            $currentStatus = $order->lifecycle_status ?? $order->status;
            $statusEnum = OrderStatus::tryFrom((string) $currentStatus);

            if ($isStaff) {
                if (! $statusEnum || ! $statusEnum->canAdminCancel()) {
                    throw ValidationException::withMessages([
                        'status' => 'لا يمكن إلغاء الطلب بعد الشحن أو التسليم.',
                    ]);
                }
            } else {
                if (! $statusEnum || ! $statusEnum->canCustomerCancel()) {
                    throw ValidationException::withMessages([
                        'status' => __('orders.messages.cannot_cancel_after_approval'),
                    ]);
                }
            }

            $finalReason = trim((string) ($reason ?: ($isStaff ? 'Canceled by administrator' : 'Canceled by customer')));

            $order->forceFill([
                'status' => OrderStatus::CANCELED->value,
                'lifecycle_status' => OrderStatus::CANCELED->value,
                'canceled_at' => now(),
                'canceled_by' => $actor->id,
                'cancellation_reason' => $finalReason,
            ])->save();

            $this->restoreStock->execute($order, $actor->id, $finalReason);
            $this->coupons->releaseForOrder($order);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => (string) $currentStatus,
                'to_status' => OrderStatus::CANCELED->value,
                'changed_by' => $actor->id,
                'notes' => $finalReason,
            ]);

            return $order->loadMissing('user');
        }, 3);

        if ($order->user?->email) {
            $this->notifications->dispatchAfterCommit(
                $order,
                $isStaff ? 'order_canceled_by_admin' : 'order_canceled_by_customer',
                $order->user->email,
                'تم إلغاء طلبك',
                'تم إلغاء الطلب بنجاح وإعادة الكمية إلى المخزون.',
            );
        }

        return $order;
    }
}
