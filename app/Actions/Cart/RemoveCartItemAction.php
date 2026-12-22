<?php

namespace App\Actions\Cart;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RemoveCartItemAction
{
    public function __construct(
        protected SyncCartTotalsAction $syncCartTotals,
    ) {}

    public function execute(int $orderItemId): void
    {
        DB::transaction(function () use ($orderItemId): void {
            $orderId = OrderItem::findOrFail($orderItemId)->order_id;
            $order = Order::lockForUpdate()->findOrFail($orderId);
            Gate::authorize('update', $order);

            $order->items()->findOrFail($orderItemId)->delete();
            $this->syncCartTotals->execute($order);
        }, 3);
    }
}
