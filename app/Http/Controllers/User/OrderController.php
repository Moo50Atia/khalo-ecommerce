<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    public function __construct(
        protected OrderRepositoryInterface $orderRepository,
    ) {}

    public function index()
    {
        $orders = $this->orderRepository->getByUser(Auth::id())->where('status', '!=', 'pending');

        return view('user.orders', compact('orders'));
    }

    public function show(int $id)
    {
        $order = $this->orderRepository->find($id);
        if (! $order) {
            return redirect()->route('user.orders')->with('error', 'Order not found');
        }

        $this->authorize('view', $order);
        $order->load('items.product.image', 'items.variant');
        $order_items = $order->items;

        return view('user.order-details', compact('order', 'order_items'));
    }
}
