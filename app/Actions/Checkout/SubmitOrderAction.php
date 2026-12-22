<?php

namespace App\Actions\Checkout;

use App\Actions\Pricing\CalculateOrderTotalsAction;
use App\Enums\InventoryMovementType;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SubmitOrderAction
{
    public function __construct(
        protected CalculateOrderTotalsAction $calculateTotals,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function execute(int $orderId, int $userId, array $validated, bool $sameAsShipping): Order
    {
        return DB::transaction(function () use ($orderId, $userId, $validated, $sameAsShipping): Order {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->first();
            if (! $order) {
                abort(404);
            }

            if ($order->user_id === $userId && $order->status !== 'pending') {
                abort(409, 'This order has already been submitted.');
            }

            Gate::authorize('update', $order);
            abort_unless($order->status === 'pending', 409, 'This order has already been submitted.');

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
                ]);
            }

            $shipping = [
                'address' => $validated['shipping_address'],
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
            ];

            $billing = $sameAsShipping
                ? $shipping
                : ['address' => $validated['billing_address'] ?? null];

            $totals = $this->calculateTotals->execute($order);

            $order->total_amount = CalculateOrderTotalsAction::fromPiastres($subtotalPiastres);
            $order->grand_total = $totals['grand_total'];
            $order->shipping_address = $shipping;
            $order->billing_address = $billing;
            $order->payment_method = $validated['payment_method'] ?? null;
            $order->notes = $validated['notes'] ?? null;
            $order->status = 'processing';
            $order->save();

            return $order;
        }, 3);
    }
}
