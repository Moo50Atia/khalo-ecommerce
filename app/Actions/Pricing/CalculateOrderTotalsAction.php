<?php

namespace App\Actions\Pricing;

use App\Models\Order;

/**
 * Performs server-authoritative order pricing in integer piastres (1 EGP = 100 piastres)
 * to eliminate floating-point rounding drift.
 */
class CalculateOrderTotalsAction
{
    public static function toPiastres(float|int|string|null $egpAmount): int
    {
        return (int) round(((float) ($egpAmount ?? 0)) * 100);
    }

    public static function fromPiastres(int $piastres): float
    {
        return round($piastres / 100, 2);
    }

    /**
     * @return array{subtotal_piastres: int, discount_piastres: int, shipping_piastres: int, grand_total_piastres: int, subtotal: float, grand_total: float}
     */
    public function execute(Order $order): array
    {
        $order->loadMissing('items');

        $subtotalPiastres = 0;
        foreach ($order->items as $item) {
            $unitPiastres = self::toPiastres($item->price);
            $subtotalPiastres += $unitPiastres * (int) $item->quantity;
        }

        $discountPiastres = self::toPiastres($order->discount_amount);
        $shippingPiastres = self::toPiastres($order->shipping_amount);
        $grandTotalPiastres = max(0, $subtotalPiastres - $discountPiastres + $shippingPiastres);

        return [
            'subtotal_piastres' => $subtotalPiastres,
            'discount_piastres' => $discountPiastres,
            'shipping_piastres' => $shippingPiastres,
            'grand_total_piastres' => $grandTotalPiastres,
            'subtotal' => self::fromPiastres($subtotalPiastres),
            'grand_total' => self::fromPiastres($grandTotalPiastres),
        ];
    }
}
