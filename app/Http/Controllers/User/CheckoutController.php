<?php

namespace App\Http\Controllers\User;

use App\Actions\Checkout\SubmitOrderAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Support\Facades\Auth;

class CheckoutController extends Controller
{
    public function __construct(
        protected OrderRepositoryInterface $orderRepository,
    ) {}

    public function show(int $id)
    {
        $order = $this->orderRepository->find($id);
        if (! $order) {
            return redirect()->route('user.cart')->with('error', 'Order not found');
        }

        $this->authorize('update', $order);
        abort_unless($order->status === 'pending' && $order->items()->exists(), 404);

        $NumOfProduct = $order->items->sum('quantity');

        return view('user.checkout', compact('order', 'NumOfProduct'));
    }

    public function store(CheckoutRequest $request, int $id, SubmitOrderAction $submitOrder)
    {
        $submitOrder->execute(
            $id,
            (int) Auth::id(),
            $request->validated(),
            $request->boolean('same_as_shipping'),
        );

        return redirect()->route('user.orders')->with('success', 'تم تأكيد الطلب!');
    }
}
