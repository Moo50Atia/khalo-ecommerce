<?php

namespace App\Actions\Cart;

use App\Actions\Pricing\CalculateOrderTotalsAction;
use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryInterface;

class SyncCartTotalsAction
{
    public function __construct(
        protected OrderRepositoryInterface $orderRepository,
        protected CalculateOrderTotalsAction $calculateTotals,
    ) {}

    public function execute(Order $order): void
    {
        $order->load('items');
        $totals = $this->calculateTotals->execute($order);

        $this->orderRepository->update($order->id, [
            'total_amount' => $totals['subtotal'],
            'grand_total' => $totals['grand_total'],
        ]);
    }
}
