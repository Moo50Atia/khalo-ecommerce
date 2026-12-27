<?php

namespace App\Actions\Cart;

use App\Actions\Pricing\CalculateOrderTotalsAction;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddToCartAction
{
    /**
     * @param  array{product_id: int, variant_id: int, quantity?: int}  $data
     */
    public function execute(int $userId, array $data): Cart
    {
        return DB::transaction(function () use ($userId, $data): Cart {
            // Serialize cart creation per authenticated customer.
            User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();

            $product = Product::query()->whereKey((int) $data['product_id'])->lockForUpdate()->first();
            $variant = ProductVariant::query()
                ->whereKey((int) $data['variant_id'])
                ->where('product_id', (int) $data['product_id'])
                ->lockForUpdate()
                ->first();

            if (! $product || ! $product->is_active || ! $variant || ($variant->is_available === false)) {
                throw ValidationException::withMessages([
                    'variant_id' => 'المنتج أو المتغير المختار غير متاح حالياً.',
                ]);
            }

            $quantity = (int) ($data['quantity'] ?? 1);
            if ($quantity < 1 || (int) $variant->stock < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => 'الكمية المطلوبة غير متوفرة في المخزون.',
                ]);
            }

            $cart = Cart::query()->firstOrCreate(
                ['user_id' => $userId],
                ['currency' => 'EGP'],
            );

            $existing = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('variant_id', $variant->id)
                ->lockForUpdate()
                ->first();

            $newQuantity = $quantity + (int) ($existing?->quantity ?? 0);
            if ($newQuantity > 99 || $newQuantity > (int) $variant->stock) {
                throw ValidationException::withMessages([
                    'quantity' => 'الكمية الإجمالية في السلة تتجاوز المخزون المتاح.',
                ]);
            }

            $unitPiastres = CalculateOrderTotalsAction::toPiastres($product->price)
                + CalculateOrderTotalsAction::toPiastres($variant->price_modifier);

            if ($existing) {
                $existing->update([
                    'quantity' => $newQuantity,
                    'unit_price_piastres' => max(0, $unitPiastres),
                ]);
            } else {
                CartItem::create([
                    'cart_id' => $cart->id,
                    'product_id' => $product->id,
                    'variant_id' => $variant->id,
                    'quantity' => $quantity,
                    'unit_price_piastres' => max(0, $unitPiastres),
                ]);
            }

            return $cart->fresh(['items.product', 'items.variant']);
        }, 3);
    }
}
