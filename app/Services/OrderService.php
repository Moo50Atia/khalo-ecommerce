<?php

namespace App\Services;

use App\Models\Order;

/**
 * Business logic for order operations — moved out of controllers.
 */
class OrderService
{
    /**
     * Calculate grand total for an order.
     */
    public function calculateGrandTotal(Order $order): float
    {
        $total = $order->items->sum(fn ($item) => (float) $item->price * (int) $item->quantity);
        $discount = $order->discount_amount ?? 0;
        $shipping = $order->shipping_amount ?? 0;

        return round($total - $discount + $shipping, 2);
    }

    /**
     * Check if an order can be deleted based on its status.
     */
    public function canDelete(Order $order): bool
    {
        return in_array($order->status, ['pending', 'canceled'], true);
    }

    /**
     * Check if a status transition is valid.
     */
    public function isValidTransition(string $from, string $to): bool
    {
        $allowed = [
            'pending' => ['processing', 'canceled'],
            'processing' => ['shipped', 'canceled'],
            'shipped' => ['delivered'],
        ];

        return in_array($to, $allowed[$from] ?? []);
    }
}
