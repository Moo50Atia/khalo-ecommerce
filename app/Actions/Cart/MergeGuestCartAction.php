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

class MergeGuestCartAction
{
    /**
     * @param  array<int|string, int>  $guestItems
     */
    public function execute(int $userId, string $token, array $guestItems): Cart
    {
        return DB::transaction(function () use ($userId, $token, $guestItems): Cart {
            User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();

            $cart = Cart::query()->firstOrCreate(
                ['user_id' => $userId],
                ['currency' => 'EGP'],
            );
            $cart = Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();

            $existingMerge = DB::table('guest_cart_merges')->where('token', $token)->first();
            if ($existingMerge) {
                if ((int) $existingMerge->user_id !== $userId) {
                    throw ValidationException::withMessages([
                        'guest_cart' => 'تعذر دمج سلة الزائر. أعد تحميل الصفحة وحاول مرة أخرى.',
                    ]);
                }

            }

            $previousItems = $existingMerge ? json_decode($existingMerge->items, true, flags: JSON_THROW_ON_ERROR) : [];
            $mergedItems = $previousItems;

            ksort($guestItems, SORT_NUMERIC);
            foreach ($guestItems as $variantId => $rawQuantity) {
                $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT);
                if ($quantity === false || $quantity < 1) {
                    throw ValidationException::withMessages([
                        'guest_cart' => 'تعذر دمج السلة: توجد كمية غير صحيحة. راجع السلة وحاول مرة أخرى.',
                    ]);
                }

                $quantity = (int) $quantity;
                $previousQuantity = (int) ($previousItems[$variantId] ?? 0);
                $additionalQuantity = max(0, $quantity - $previousQuantity);
                $mergedItems[$variantId] = max($previousQuantity, $quantity);
                if ($additionalQuantity === 0) {
                    continue;
                }

                $variantReference = ProductVariant::query()->whereKey((int) $variantId)->first();
                $product = $variantReference
                    ? Product::query()->whereKey($variantReference->product_id)->lockForUpdate()->first()
                    : null;
                $variant = $variantReference
                    ? ProductVariant::query()->whereKey((int) $variantId)->lockForUpdate()->first()
                    : null;

                if (
                    ! $variant ||
                    ! $product ||
                    ! $product->is_active ||
                    ! $variant->is_available ||
                    $additionalQuantity < 1
                ) {
                    throw ValidationException::withMessages([
                        'guest_cart' => 'تعذر دمج السلة: يوجد منتج غير متاح. راجع السلة واحذف العنصر أو عدّل كميته.',
                    ]);
                }

                $line = CartItem::query()
                    ->where('cart_id', $cart->id)
                    ->where('variant_id', $variant->id)
                    ->lockForUpdate()
                    ->first();
                $mergedQuantity = $additionalQuantity + (int) ($line?->quantity ?? 0);

                if ($mergedQuantity > 99 || $mergedQuantity > (int) $variant->stock) {
                    throw ValidationException::withMessages([
                        'guest_cart' => 'تعذر دمج السلة: الكمية المطلوبة تتجاوز المخزون المتاح. عدّل الكمية ثم حاول مرة أخرى.',
                    ]);
                }

                $unitPrice = CalculateOrderTotalsAction::toPiastres($product->price)
                    + CalculateOrderTotalsAction::toPiastres($variant->price_modifier);
                if ($unitPrice < 0 || $unitPrice > 999_999_999_999) {
                    throw ValidationException::withMessages([
                        'guest_cart' => 'تعذر دمج السلة بسبب تغير سعر أحد المنتجات. احذف العنصر أو تواصل مع المتجر.',
                    ]);
                }

                if ($line) {
                    $line->update([
                        'quantity' => $mergedQuantity,
                        'unit_price_piastres' => $unitPrice,
                    ]);
                } else {
                    CartItem::query()->create([
                        'cart_id' => $cart->id,
                        'product_id' => $product->id,
                        'variant_id' => $variant->id,
                        'quantity' => $additionalQuantity,
                        'unit_price_piastres' => $unitPrice,
                    ]);
                }
            }

            if ($existingMerge) {
                DB::table('guest_cart_merges')->where('token', $token)->update([
                    'items' => json_encode($mergedItems, JSON_THROW_ON_ERROR),
                ]);
            } else {
                DB::table('guest_cart_merges')->insert([
                    'token' => $token,
                    'user_id' => $userId,
                    'items' => json_encode($mergedItems, JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            }

            return $cart->fresh(['items.product', 'items.variant']);
        }, 3);
    }
}
