<?php

namespace App\Repositories;

use App\Models\Coupon;
use App\Repositories\Contracts\CouponRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class CouponRepository extends BaseRepository implements CouponRepositoryInterface
{
    protected function getModel(): Coupon
    {
        return new Coupon;
    }

    public function getWithProducts(): Collection
    {
        return $this->resetQuery()
            ->with(['product'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getActive(): Collection
    {
        return $this->resetQuery()
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('valid_from')->orWhere('valid_from', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('valid_to')->orWhere('valid_to', '>=', now());
            })
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getExpired(): Collection
    {
        return $this->resetQuery()
            ->where('valid_to', '<', now())
            ->orderBy('valid_to', 'desc')
            ->get();
    }

    public function getByType(string $type): Collection
    {
        return $this->resetQuery()
            ->where('discount_type', $type)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getByStatus(string $status): Collection
    {
        return $this->resetQuery()
            ->where('is_active', $status === 'active')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getByCode(string $code): ?object
    {
        return $this->resetQuery()
            ->where('code', $code)
            ->first();
    }

    public function search(string $query): Collection
    {
        return $this->resetQuery()
            ->where('code', 'like', '%'.$query.'%')
            ->orWhere('description', 'like', '%'.$query.'%')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getStatistics(): array
    {
        $allCoupons = $this->resetQuery()->get();

        return [
            'total_coupons' => $allCoupons->count(),
            'active_coupons' => $allCoupons->where('is_active', true)->count(),
            'inactive_coupons' => $allCoupons->where('is_active', false)->count(),
            'expired_coupons' => $allCoupons->filter(function ($coupon) {
                return $coupon->valid_to && $coupon->valid_to < now();
            })->count(),
            'percentage_coupons' => $allCoupons->where('discount_type', 'percentage')->count(),
            'fixed_coupons' => $allCoupons->where('discount_type', 'fixed_amount')->count(),
        ];
    }

    public function getForAdmin(array $filters = []): LengthAwarePaginator
    {
        $query = $this->resetQuery()
            ->with(['product']);

        // Apply filters
        if (isset($filters['search']) && $filters['search']) {
            $query->where(function ($q) use ($filters) {
                $q->where('code', 'like', '%'.$filters['search'].'%')
                    ->orWhere('description', 'like', '%'.$filters['search'].'%');
            });
        }

        if (isset($filters['status']) && $filters['status']) {
            $query->where('is_active', $filters['status'] === 'active');
        }

        if (isset($filters['type']) && $filters['type']) {
            $query->where('discount_type', $filters['type']);
        }

        if (isset($filters['expired'])) {
            if ($filters['expired'] === 'yes') {
                $query->where('valid_to', '<', now());
            } elseif ($filters['expired'] === 'no') {
                $query->where(function ($q) {
                    $q->whereNull('valid_to')->orWhere('valid_to', '>', now());
                });
            }
        }

        if (isset($filters['min_discount']) && $filters['min_discount']) {
            $query->where('discount_value', '>=', $filters['min_discount']);
        }

        if (isset($filters['max_discount']) && $filters['max_discount']) {
            $query->where('discount_value', '<=', $filters['max_discount']);
        }

        // Default sorting
        $query->orderBy('created_at', 'desc');

        return $query->paginate($filters['per_page'] ?? 15);
    }

    public function getValidForDate(string $date): Collection
    {
        return $this->resetQuery()
            ->where('is_active', true)
            ->where(function ($query) use ($date) {
                $query->whereNull('valid_from')->orWhere('valid_from', '<=', $date);
            })
            ->where(function ($query) use ($date) {
                $query->whereNull('valid_to')->orWhere('valid_to', '>=', $date);
            })
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getByMinimumAmount(float $amount): Collection
    {
        return $this->resetQuery()
            ->where('min_order_amount', '<=', $amount)
            ->where('is_active', true)
            ->orderBy('min_order_amount', 'desc')
            ->get();
    }

    public function getByUsageLimit(int $limit): Collection
    {
        return $this->resetQuery()
            ->where('max_uses', $limit)
            ->get();
    }

    public function getRecentActive(int $limit = 5): Collection
    {
        return $this->resetQuery()
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('valid_from')->orWhere('valid_from', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('valid_to')->orWhere('valid_to', '>=', now());
            })
            ->orderBy('created_at', 'desc')
            ->take($limit)
            ->get();
    }
}
