<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    public function __construct(
        protected OrderRepositoryInterface $orderRepository,
    ) {}

    public function index()
    {
        $allOrders = $this->orderRepository->getByUser(Auth::id())
            ->filter(fn ($order) => $order->status !== 'pending')
            ->values();
        $perPage = 15;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $orders = new LengthAwarePaginator(
            $allOrders->forPage($page, $perPage)->values(),
            $allOrders->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()],
        );

        return view('user.orders', compact('orders'));
    }

    public function show(int $id)
    {
        $order = $this->orderRepository->find($id);
        if (! $order) {
            return redirect()->route('user.orders')->with('error', __('orders.messages.not_found'));
        }

        $this->authorize('view', $order);
        $order->load('items.product.image', 'items.variant');
        $order_items = $order->items;

        return view('user.order-details', compact('order', 'order_items'));
    }
}
