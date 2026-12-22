<?php

namespace App\Actions\Cart;

use App\Actions\Pricing\CalculateOrderTotalsAction;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdateCartAction
{
    public function __construct(
        protected SyncCartTotalsAction $syncCartTotals,
    ) {}

    /**
     * @param  array<int|string, array{quantity: int}>  $requestedItems
     */
    public function execute(int $orderId, array $requestedItems): Order
    {
        return DB::transaction(function () use ($orderId, $requestedItems): Order {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            Gate::authorize('update', $order);

            $items = $order->items()->with(['product', 'variant'])->get()->keyBy('id');

            foreach ($requestedItems as $itemId => $itemData) {
                $item = $items->get($itemId);
                if (
                    ! $item?->product?->is_active ||
                    ! $item->variant ||
                    $item->variant->product_id !== $item->product_id ||
                    (int) $itemData['quantity'] > (int) $item->variant->stock
                ) {
                    throw ValidationException::withMessages([
                        'items' => 'One or more cart items are no longer available.',
                    ]);
                }

                $unitPiastres = CalculateOrderTotalsAction::toPiastres($item->product->price)
                    + CalculateOrderTotalsAction::toPiastres($item->variant->price_modifier);

                $item->update([
                    'quantity' => (int) $itemData['quantity'],
                    'price' => CalculateOrderTotalsAction::fromPiastres($unitPiastres),
                ]);
            }

            $this->syncCartTotals->execute($order);

            return $order->fresh();
        }, 3);
    }
}
