<?php

namespace App\Actions\Checkout;

use App\Actions\Pricing\CalculateOrderTotalsAction;
use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\ProductVariant;
use App\Services\CouponValidationService;
use App\Services\OrderNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SubmitOrderAction
{
    public function __construct(
        protected CalculateOrderTotalsAction $calculateTotals,
        protected CouponValidationService $coupons,
        protected OrderNotificationService $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function execute(int $orderId, int $userId, array $validated, bool $sameAsShipping): Order
    {
        $order = DB::transaction(function () use ($orderId, $userId, $validated, $sameAsShipping): Order {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->first();
            if (! $order) {
                abort(404);
            }

            if ($order->user_id === $userId && $order->isSubmitted()) {
                abort(409, 'This order has already been submitted.');
            }

            Gate::authorize('update', $order);
            abort_unless($order->status === 'pending' && $order->lifecycle_status === null, 409, 'This order has already been submitted.');

            $items = $order->items()
                ->with(['product' => fn ($query) => $query->lockForUpdate()])
                ->lockForUpdate()
                ->get();

            abort_if($items->isEmpty(), 422, 'Add at least one item before checkout.');

            $subtotalPiastres = 0;

            foreach ($items as $item) {
                $variant = ProductVariant::query()->whereKey($item->variant_id)->lockForUpdate()->first();

                if (
                    ! $item->product ||
                    ! $item->product->is_active ||
                    ! $variant ||
                    $variant->product_id !== $item->product_id ||
                    (int) $item->quantity < 1 ||
                    (int) $item->quantity > (int) $variant->stock
                ) {
                    throw ValidationException::withMessages([
                        'items' => 'A cart item is no longer available in the requested quantity.',
                    ]);
                }

                $currentUnitPiastres = CalculateOrderTotalsAction::toPiastres($item->product->price)
                    + CalculateOrderTotalsAction::toPiastres($variant->price_modifier);
                $itemUnitPiastres = CalculateOrderTotalsAction::toPiastres($item->price);

                if ($itemUnitPiastres !== $currentUnitPiastres) {
                    throw ValidationException::withMessages([
                        'items' => 'A product price changed. Review your cart before placing the order.',
                    ]);
                }

                $subtotalPiastres += $currentUnitPiastres * (int) $item->quantity;

                $previousStock = (int) $variant->stock;
                $variant->stock = $previousStock - (int) $item->quantity;
                $variant->save();

                InventoryMovement::create([
                    'product_id' => $item->product_id,
                    'variant_id' => $variant->id,
                    'movement_type' => InventoryMovementType::OUT->value,
                    'quantity' => -(int) $item->quantity,
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                    'previous_stock' => $previousStock,
                    'new_stock' => (int) $variant->stock,
                    'created_by' => $userId,
                    'reason' => 'Order submitted',
                ]);
            }

            $discountPiastres = 0;
            $appliedCoupon = null;
            if (! empty($validated['coupon_code'])) {
                $productIds = $items->pluck('product_id')->map(fn ($id) => (int) $id);
                $result = $this->coupons->validate((string) $validated['coupon_code'], $userId, $subtotalPiastres, $productIds);
                $appliedCoupon = $result['coupon'];
                $discountPiastres = $result['discount_piastres'];
            }

            $shipping = array_filter([
                'address' => $validated['shipping_address'],
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'governorate' => $validated['governorate'] ?? null,
                'city' => $validated['city'] ?? null,
                'street' => $validated['street'] ?? null,
                'building_number' => $validated['building_number'] ?? null,
                'floor' => $validated['floor'] ?? null,
                'apartment' => $validated['apartment'] ?? null,
                'instructions' => $validated['instructions'] ?? null,
            ], fn ($v) => $v !== null);

            $billing = $sameAsShipping
                ? $shipping
                : ['address' => $validated['billing_address'] ?? null];

            $order->skipObserverHistory = true;
            $order->total_amount = CalculateOrderTotalsAction::fromPiastres($subtotalPiastres);
            $order->discount_amount = CalculateOrderTotalsAction::fromPiastres($discountPiastres);
            $order->coupon_id = $appliedCoupon?->id;
            $order->shipping_address = $shipping;
            $order->address_snapshot = $shipping;
            $order->billing_address = $billing;
            // Deferred payment boundary: keep payment_method nullable and payment_status unpaid.
            $order->payment_method = $validated['payment_method'] ?? null;
            $order->payment_status = 'unpaid';
            $order->notes = $validated['notes'] ?? null;
            $order->idempotency_key = $validated['idempotency_key'] ?? null;
            $order->status = OrderStatus::PROCESSING->value;
            $order->lifecycle_status = OrderStatus::AWAITING_APPROVAL->value;
            $order->stock_deducted_at = now();
            $order->save();

            if ($appliedCoupon) {
                $this->coupons->redeem($appliedCoupon, $order, $discountPiastres);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => 'cart',
                'to_status' => OrderStatus::AWAITING_APPROVAL->value,
                'changed_by' => $userId,
                'notes' => 'Order submitted by customer awaiting admin approval',
            ]);

            return $order->loadMissing('user');
        }, 3);

        if ($order->user?->email) {
            $this->notifications->dispatchAfterCommit(
                $order,
                'order_submitted',
                $order->user->email,
                'تم استلام طلبك بنجاح',
                'تم إرسال طلبك بنجاح وهو الآن في انتظار موافقة الإدارة.',
            );
        }

        return $order;
    }
}
