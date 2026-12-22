<?php

namespace App\Services;

use App\Actions\Pricing\CalculateOrderTotalsAction;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CouponValidationService
{
    /**
     * Validate a coupon against subtotal (in integer piastres), customer, and product IDs.
     * Uses row-level locking when called inside an active database transaction.
     *
     * @param  Collection<int, int>  $productIds
     * @return array{coupon: Coupon, discount_piastres: int}
     */
    public function validate(string $code, int $userId, int $subtotalPiastres, Collection $productIds, bool $lock = false): array
    {
        $query = Coupon::query()->where('code', trim($code));
        if ($lock) {
            $query->lockForUpdate();
        }
        $coupon = $query->first();

        if (! $coupon || ! $coupon->is_active) {
            throw ValidationException::withMessages(['coupon_code' => 'الكوبون غير صالح أو غير مفعل.']);
        }

        $now = now();
        if (($coupon->valid_from && $now->lt($coupon->valid_from)) || ($coupon->valid_to && $now->gt($coupon->valid_to))) {
            throw ValidationException::withMessages(['coupon_code' => 'انتهت صلاحية هذا الكوبون أو لم يبدأ بعد.']);
        }

        $minOrderPiastres = CalculateOrderTotalsAction::toPiastres($coupon->min_order_amount);
        if ($minOrderPiastres > 0 && $subtotalPiastres < $minOrderPiastres) {
            throw ValidationException::withMessages(['coupon_code' => 'قيمة الطلب أقل من الحد الأدنى المطلوب للكوبون.']);
        }

        if ($coupon->product_id !== null && ! $productIds->contains((int) $coupon->product_id)) {
            throw ValidationException::withMessages(['coupon_code' => 'هذا الكوبون غير منطبق على المنتجات في سلتك.']);
        }

        if ($coupon->max_uses !== null) {
            $activeUses = CouponRedemption::query()
                ->where('coupon_id', $coupon->id)
                ->whereNull('released_at')
                ->count();

            if ($activeUses >= (int) $coupon->max_uses) {
                throw ValidationException::withMessages(['coupon_code' => 'تم استنفاد الحد الأقصى لاستخدام هذا الكوبون.']);
            }
        }

        if ($coupon->per_customer_limit !== null) {
            $userUses = CouponRedemption::query()
                ->where('coupon_id', $coupon->id)
                ->where('user_id', $userId)
                ->whereNull('released_at')
                ->count();

            if ($userUses >= (int) $coupon->per_customer_limit) {
                throw ValidationException::withMessages(['coupon_code' => 'تجاوزت الحد المسموح لاستخدام هذا الكوبون.']);
            }
        }

        if ($coupon->discount_type === 'percentage') {
            $basisPoints = CalculateOrderTotalsAction::toPiastres($coupon->discount_value);
            $discountPiastres = intdiv($subtotalPiastres * max(0, min(10000, $basisPoints)), 10000);
        } else {
            $discountPiastres = CalculateOrderTotalsAction::toPiastres($coupon->discount_value);
        }

        return [
            'coupon' => $coupon,
            'discount_piastres' => min($subtotalPiastres, max(0, $discountPiastres)),
        ];
    }

    public function redeem(Coupon $coupon, Order $order, int $discountPiastres): CouponRedemption
    {
        return CouponRedemption::query()->firstOrCreate(
            ['coupon_id' => $coupon->id, 'order_id' => $order->id],
            [
                'user_id' => $order->user_id,
                'discount_piastres' => max(0, $discountPiastres),
                'released_at' => null,
            ],
        );
    }

    public function releaseForOrder(Order $order): void
    {
        CouponRedemption::query()
            ->where('order_id', $order->id)
            ->whereNull('released_at')
            ->update(['released_at' => now()]);
    }
}
