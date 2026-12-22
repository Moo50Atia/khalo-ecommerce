<?php

namespace App\Http\Controllers\User;

use App\Actions\Cart\AddToCartAction;
use App\Actions\Cart\RemoveCartItemAction;
use App\Actions\Cart\UpdateCartAction;
use App\Actions\Pricing\CalculateOrderTotalsAction;
use App\Http\Controllers\Controller;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    public function __construct(
        protected OrderRepositoryInterface $orderRepository,
        protected CalculateOrderTotalsAction $calculateTotals,
    ) {}

    public function index()
    {
        $order = $this->orderRepository->getPendingOrder(Auth::id());
        if (! $order || $order->items->isEmpty()) {
            return redirect()->route('products.index')->with('NoProduct', 'No product in the cart');
        }

        $total = $this->calculateTotals->execute($order)['subtotal'];

        return view('user.cart', compact('order', 'total'));
    }

    public function store(Request $request, AddToCartAction $addToCart)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:99'],
        ]);

        $addToCart->execute((int) Auth::id(), $data);

        return redirect()->route('user.cart')->with('done', 'Your product was added to the cart.');
    }

    public function update(Request $request, int $id, UpdateCartAction $updateCart)
    {
        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $updateCart->execute($id, $data['items']);

        return redirect()->route('user.checkout', $id)->with('success', 'Cart updated successfully!');
    }

    public function destroy(int $id, RemoveCartItemAction $removeCartItem)
    {
        $removeCartItem->execute($id);

        return redirect()->route('user.cart');
    }
}
