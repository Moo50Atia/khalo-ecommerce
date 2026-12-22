<?php

namespace App\Actions\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RemoveCartItemAction
{
    public function execute(int $cartItemId): void
    {
        DB::transaction(function () use ($cartItemId): void {
            $cartId = CartItem::query()->findOrFail($cartItemId)->cart_id;
            $cart = Cart::query()->lockForUpdate()->findOrFail($cartId);
            Gate::authorize('update', $cart);

            $cart->items()->findOrFail($cartItemId)->delete();
        }, 3);
    }
}
