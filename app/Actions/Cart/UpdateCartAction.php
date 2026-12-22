<?php

namespace App\Actions\Cart;

use App\Actions\Pricing\CalculateOrderTotalsAction;
use App\Models\Cart;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdateCartAction
{
    /**
     * @param  array<int|string, array{quantity: int}>  $requestedItems
     */
    public function execute(int $cartId, array $requestedItems): Cart
    {
        return DB::transaction(function () use ($cartId, $requestedItems): Cart {
            $cart = Cart::query()->lockForUpdate()->findOrFail($cartId);
            Gate::authorize('update', $cart);

            $items = $cart->items()->with(['product', 'variant'])->get()->keyBy('id');

            foreach ($requestedItems as $itemId => $itemData) {
                $item = $items->get($itemId);
                $quantity = (int) ($itemData['quantity'] ?? 0);

                if (
                    ! $item ||
                    ! $item->product?->is_active ||
                    ! $item->variant ||
                    $item->variant->product_id !== $item->product_id ||
                    $item->variant->is_available === false ||
                    $quantity < 1 ||
                    $quantity > 99 ||
                    $quantity > (int) $item->variant->stock
                ) {
                    throw ValidationException::withMessages([
                        'items' => 'أحد عناصر السلة غير متاح بالكمية المطلوبة.',
                    ]);
                }

                $unitPiastres = CalculateOrderTotalsAction::toPiastres($item->product->price)
                    + CalculateOrderTotalsAction::toPiastres($item->variant->price_modifier);

                $item->update([
                    'quantity' => $quantity,
                    'unit_price_piastres' => max(0, $unitPiastres),
                ]);
            }

            return $cart->fresh(['items.product', 'items.variant']);
        }, 3);
    }
}
