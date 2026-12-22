<?php

namespace App\Http\Controllers\User;

use App\Actions\Checkout\SubmitOrderAction;
use App\Actions\Pricing\CalculateOrderTotalsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Models\Cart;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function show(int $id)
    {
        $cart = Cart::query()
            ->with(['items.product', 'items.variant', 'coupon'])
            ->find($id);

        if (! $cart) {
            return redirect()->route('user.cart')->with('error', 'سلة التسوق غير موجودة.');
        }

        $this->authorize('update', $cart);
        abort_if($cart->items->isEmpty(), 404);

        $NumOfProduct = $cart->items->sum('quantity');
        $total = CalculateOrderTotalsAction::fromPiastres($cart->totalPiastres());
        $idempotencyKey = (string) Str::uuid();

        return view('user.checkout', [
            'cart' => $cart,
            'order' => $cart,
            'NumOfProduct' => $NumOfProduct,
            'total' => $total,
            'idempotencyKey' => $idempotencyKey,
        ]);
    }

    public function store(CheckoutRequest $request, int $id, SubmitOrderAction $submitOrder)
    {
        $order = $submitOrder->executeFromCart(
            $id,
            (int) Auth::id(),
            $request->validated(),
            $request->boolean('same_as_shipping', true),
        );

        return redirect()
            ->route('user.order-details', $order->id)
            ->with('success', 'تم استلام طلبك بنجاح وهو الآن في انتظار موافقة الإدارة.');
    }
}
