<?php

namespace App\Actions\Checkout;

use App\Actions\Pricing\CalculateOrderTotalsAction;
use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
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
     * Authoritative Phase 1 checkout: atomically converts an active persistent Cart
     * into a submitted Order in `awaiting_approval` status.
     *
     * @param  array<string, mixed>  $validated
     */
    public function executeFromCart(int $cartId, int $userId, array $validated, bool $sameAsShipping = true): Order
    {
        $idempotencyKey = ! empty($validated['idempotency_key']) ? trim((string) $validated['idempotency_key']) : null;
        $isDuplicate = false;

        $order = DB::transaction(function () use ($cartId, $userId, $validated, $sameAsShipping, $idempotencyKey, &$isDuplicate): Order {
            if ($idempotencyKey !== null) {
                $existing = Order::query()->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
                if ($existing) {
                    if ($existing->user_id !== $userId) {
                        abort(409, 'Idempotency key conflict.');
                    }
                    $isDuplicate = true;

                    return $existing->loadMissing(['user', 'items']);
                }
            }

            $cart = Cart::query()->whereKey($cartId)->lockForUpdate()->first();
            if (! $cart) {
                abort(404);
            }

            Gate::authorize('update', $cart);

            $items = $cart->items()->orderBy('variant_id')->lockForUpdate()->get();
            abort_if($items->isEmpty(), 422, 'سلة التسوق فارغة. أضف منتجاً واحداً على الأقل قبل إتمام الطلب.');

            $subtotalPiastres = 0;
            $preparedLines = [];

            foreach ($items as $item) {
                $product = Product::query()->whereKey($item->product_id)->lockForUpdate()->first();
                $variant = ProductVariant::query()->whereKey($item->variant_id)->lockForUpdate()->first();

                if (
                    ! $product ||
                    ! $product->is_active ||
                    ! $variant ||
                    $variant->product_id !== $product->id ||
                    $variant->is_available === false ||
                    (int) $item->quantity < 1 ||
                    (int) $item->quantity > (int) $variant->stock
                ) {
                    throw ValidationException::withMessages([
                        'items' => 'أحد عناصر السلة غير متاح بالكمية المطلوبة.',
                    ]);
                }

                $currentUnitPiastres = CalculateOrderTotalsAction::toPiastres($product->price)
                    + CalculateOrderTotalsAction::toPiastres($variant->price_modifier);

                if ((int) $item->unit_price_piastres !== $currentUnitPiastres) {
                    throw ValidationException::withMessages([
                        'items' => 'تغير سعر أحد المنتجات منذ إضافته للسلة. يرجى مراجعة السلة قبل تأكيد الطلب.',
                    ]);
                }

                $qty = (int) $item->quantity;
                $subtotalPiastres += $currentUnitPiastres * $qty;

                $preparedLines[] = [
                    'product' => $product,
                    'variant' => $variant,
                    'quantity' => $qty,
                    'unit_price_piastres' => $currentUnitPiastres,
                ];
            }

            $discountPiastres = 0;
            $appliedCoupon = null;
            $couponCode = ! empty($validated['coupon_code'])
                ? (string) $validated['coupon_code']
                : ($cart->coupon?->code ?? null);

            if ($couponCode !== null && trim($couponCode) !== '') {
                $productIds = collect($preparedLines)->map(fn (array $line): int => (int) $line['product']->id);
                $result = $this->coupons->validate($couponCode, $userId, $subtotalPiastres, $productIds, lock: true);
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

            $order = new Order;
            $order->skipObserverHistory = true;
            $order->user_id = $userId;
            $order->total_amount = CalculateOrderTotalsAction::fromPiastres($subtotalPiastres);
            $order->discount_amount = CalculateOrderTotalsAction::fromPiastres($discountPiastres);
            $order->shipping_amount = 0;
            $order->coupon_id = $appliedCoupon?->id;
            $order->coupon_code_snapshot = $appliedCoupon?->code;
            $order->shipping_address = $shipping;
            $order->address_snapshot = $shipping;
            $order->billing_address = $billing;
            $order->payment_method = $validated['payment_method'] ?? null;
            $order->payment_status = 'unpaid';
            $order->notes = $validated['notes'] ?? null;
            $order->idempotency_key = $idempotencyKey;
            $order->status = OrderStatus::PROCESSING->value;
            $order->lifecycle_status = OrderStatus::AWAITING_APPROVAL->value;
            $order->stock_deducted_at = now();
            $order->save();

            foreach ($preparedLines as $line) {
                $product = $line['product'];
                $variant = $line['variant'];
                $qty = $line['quantity'];
                $unitPiastres = $line['unit_price_piastres'];

                $variantLabel = trim(($variant->option_name ?? '').': '.($variant->option_value ?? ''), ': ');

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'variant_id' => $variant->id,
                    'vendor_id' => $product->vendor_id,
                    'product_name' => $product->name,
                    'variant_label' => $variantLabel !== '' ? $variantLabel : null,
                    'variant_sku' => $variant->sku ?? null,
                    'quantity' => $qty,
                    'unit_price_piastres' => $unitPiastres,
                    'price' => CalculateOrderTotalsAction::fromPiastres($unitPiastres),
                ]);

                $previousStock = (int) $variant->stock;
                $variant->stock = $previousStock - $qty;
                $variant->save();

                InventoryMovement::create([
                    'product_id' => $product->id,
                    'variant_id' => $variant->id,
                    'movement_type' => InventoryMovementType::OUT->value,
                    'quantity' => -$qty,
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                    'previous_stock' => $previousStock,
                    'new_stock' => (int) $variant->stock,
                    'created_by' => $userId,
                    'reason' => 'Order submitted',
                ]);
            }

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

            $cart->items()->delete();
            $cart->update(['coupon_id' => null]);

            return $order->loadMissing(['user', 'items']);
        }, 3);

        if (! $isDuplicate && $order->user?->email) {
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

    /**
     * Backward-compatible wrapper for legacy callers passing an unsubmitted pending Order ID.
     *
     * @param  array<string, mixed>  $validated
     */
    public function execute(int $orderId, int $userId, array $validated, bool $sameAsShipping): Order
    {
        $idempotencyKey = ! empty($validated['idempotency_key']) ? trim((string) $validated['idempotency_key']) : null;
        $isDuplicate = false;

        $order = DB::transaction(function () use ($orderId, $userId, $validated, $sameAsShipping, $idempotencyKey, &$isDuplicate): Order {
            if ($idempotencyKey !== null) {
                $existing = Order::query()->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
                if ($existing) {
                    if ($existing->user_id !== $userId) {
                        abort(409, 'Idempotency key conflict.');
                    }
                    $isDuplicate = true;

                    return $existing->loadMissing('user');
                }
            }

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
                ->orderBy('variant_id')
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
                    $variant->is_available === false ||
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

                $variantLabel = trim(($variant->option_name ?? '').': '.($variant->option_value ?? ''), ': ');
                $item->forceFill([
                    'product_name' => $item->product->name,
                    'variant_label' => $variantLabel !== '' ? $variantLabel : null,
                    'variant_sku' => $variant->sku ?? null,
                    'unit_price_piastres' => $currentUnitPiastres,
                ])->save();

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
                $result = $this->coupons->validate((string) $validated['coupon_code'], $userId, $subtotalPiastres, $productIds, lock: true);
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
            $order->coupon_code_snapshot = $appliedCoupon?->code;
            $order->shipping_address = $shipping;
            $order->address_snapshot = $shipping;
            $order->billing_address = $billing;
            $order->payment_method = $validated['payment_method'] ?? null;
            $order->payment_status = 'unpaid';
            $order->notes = $validated['notes'] ?? null;
            $order->idempotency_key = $idempotencyKey;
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

        if (! $isDuplicate && $order->user?->email) {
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
