<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * DashboardService — single-brand admin dashboard aggregates.
 */
class DashboardService
{
    public function getAdminDashboard(User $admin): array
    {
        if ($admin->role === 'admin' && $admin->addresses->pluck('city')->filter()->isNotEmpty()) {
            return $this->getScopedDashboard($admin);
        }

        return [
            'stats' => $this->getStats(),
            'charts' => $this->getChartData(),
            'recent' => $this->getRecentItems(),
        ];
    }

    /** City-assigned administrators see the same records as the management lists. */
    private function getScopedDashboard(User $admin): array
    {
        $products = Product::query()->forAdmin($admin);
        $orders = Order::query()->forAdmin($admin);
        $users = User::query()->forAdmin($admin);
        $productStats = (clone $products)->selectRaw('COUNT(*) as total,
            COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) as active,
            COALESCE(SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END), 0) as inactive,
            COALESCE(SUM(CASE WHEN is_featured = 1 THEN 1 ELSE 0 END), 0) as featured,
            COALESCE(AVG(price), 0) as avg_price')->first();
        $status = 'COALESCE(lifecycle_status, status)';
        $orderStats = (clone $orders)->selectRaw("COUNT(*) as total,
            COALESCE(SUM(CASE WHEN $status IN ('pending', 'awaiting_approval') THEN 1 ELSE 0 END), 0) as pending,
            COALESCE(SUM(CASE WHEN $status IN ('processing', 'preparing', 'ready_for_delivery', 'shipped') THEN 1 ELSE 0 END), 0) as processing,
            COALESCE(SUM(CASE WHEN $status = 'delivered' THEN 1 ELSE 0 END), 0) as completed,
            COALESCE(SUM(CASE WHEN $status IN ('cancelled', 'canceled', 'rejected') THEN 1 ELSE 0 END), 0) as cancelled,
            COALESCE(SUM(CASE WHEN $status NOT IN ('cancelled', 'canceled', 'rejected') THEN grand_total ELSE 0 END), 0) as total_revenue,
            COALESCE(AVG(CASE WHEN $status NOT IN ('cancelled', 'canceled', 'rejected') THEN grand_total END), 0) as avg_order_value")->first();
        $userStats = (clone $users)->selectRaw("COUNT(*) as total,
            COALESCE(SUM(CASE WHEN role = 'user' THEN 1 ELSE 0 END), 0) as customers,
            COALESCE(SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END), 0) as active")->first();

        $monthlyOrders = (clone $orders)->where('created_at', '>=', now()->subMonths(5)->startOfMonth())
            ->get(['created_at', 'status', 'lifecycle_status', 'grand_total'])
            ->groupBy(fn (Order $order) => $order->created_at->format('Y-m'))
            ->map(fn ($items, $month) => (object) [
                'month_key' => $month,
                'label' => Carbon::createFromFormat('Y-m', $month)->format('M Y'),
                'order_count' => $items->count(),
                'revenue' => $items->filter(fn (Order $order) => ! in_array($order->lifecycle_status ?? $order->status, ['cancelled', 'canceled', 'rejected'], true))->sum('grand_total'),
            ])->values()->all();
        $byStatus = (clone $orders)->selectRaw("$status as status, COUNT(*) as count")->groupByRaw($status)->get();

        return [
            'stats' => ['products' => $productStats->getAttributes(), 'orders' => $orderStats->getAttributes(), 'users' => $userStats->getAttributes()],
            'charts' => ['monthly_orders' => $monthlyOrders, 'orders_by_status' => $byStatus],
            'recent' => [
                'recent_orders' => (clone $orders)->with('user:id,name')->select('id', 'order_number', 'status', 'lifecycle_status', 'grand_total', 'user_id', 'created_at')->latest()->limit(5)->get(),
                'recent_products' => (clone $products)->select('id', 'name', 'price', 'is_active', 'created_at')->latest()->limit(5)->get(),
            ],
        ];
    }

    protected function getStats(): array
    {
        return Cache::remember('dashboard:stats', 300, function () {
            $productStats = DB::selectOne('
                SELECT
                    COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS active,
                    COALESCE(SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END), 0) AS inactive,
                    COALESCE(SUM(CASE WHEN is_featured = 1 THEN 1 ELSE 0 END), 0) AS featured,
                    COALESCE(AVG(price), 0) AS avg_price
                FROM products
            ');

            $orderStats = DB::selectOne("
                SELECT
                    COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN status IN ('pending', 'awaiting_approval') THEN 1 ELSE 0 END), 0) AS pending,
                    COALESCE(SUM(CASE WHEN status IN ('processing', 'preparing', 'ready_for_delivery', 'shipped') THEN 1 ELSE 0 END), 0) AS processing,
                    COALESCE(SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END), 0) AS completed,
                    COALESCE(SUM(CASE WHEN status IN ('cancelled', 'canceled', 'rejected') THEN 1 ELSE 0 END), 0) AS cancelled,
                    COALESCE(SUM(CASE WHEN status NOT IN ('cancelled', 'canceled', 'rejected') THEN grand_total ELSE 0 END), 0) AS total_revenue,
                    COALESCE(AVG(CASE WHEN status NOT IN ('cancelled', 'canceled', 'rejected') THEN grand_total END), 0) AS avg_order_value
                FROM (SELECT COALESCE(lifecycle_status, status) AS status, grand_total FROM orders) AS effective_orders
            ");

            $userStats = DB::selectOne("
                SELECT
                    COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN role = 'user' THEN 1 ELSE 0 END), 0) AS customers,
                    COALESCE(SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END), 0) AS active
                FROM users
            ");

            return [
                'products' => (array) $productStats,
                'orders' => (array) $orderStats,
                'users' => (array) $userStats,
            ];
        });
    }

    protected function getChartData(): array
    {
        return Cache::remember('dashboard:charts', 3600, function () {
            $since = now()->subMonths(5)->startOfMonth();
            $monthlyOrders = Order::query()
                ->where('created_at', '>=', $since)
                ->get(['created_at', 'status', 'lifecycle_status', 'grand_total'])
                ->groupBy(fn (Order $order) => $order->created_at->format('Y-m'))
                ->map(function ($orders, $month) {
                    return (object) [
                        'month_key' => $month,
                        'label' => Carbon::createFromFormat('Y-m', $month)->format('M Y'),
                        'order_count' => $orders->count(),
                        'revenue' => $orders->filter(fn (Order $order) => ! in_array($order->lifecycle_status ?? $order->status, ['cancelled', 'canceled', 'rejected'], true))->sum('grand_total'),
                    ];
                })
                ->values()
                ->all();

            $ordersByStatus = DB::select('
                SELECT COALESCE(lifecycle_status, status) AS status, COUNT(*) AS count
                FROM orders
                GROUP BY COALESCE(lifecycle_status, status)
            ');

            return [
                'monthly_orders' => $monthlyOrders,
                'orders_by_status' => $ordersByStatus,
            ];
        });
    }

    protected function getRecentItems(): array
    {
        return [
            'recent_orders' => Order::with('user:id,name')
                ->select('id', 'order_number', 'status', 'lifecycle_status', 'grand_total', 'user_id', 'created_at')
                ->latest()
                ->limit(5)
                ->get(),
            'recent_products' => Product::query()
                ->select('id', 'name', 'price', 'is_active', 'created_at')
                ->latest()
                ->limit(5)
                ->get(),
        ];
    }

    public static function clearCache(): void
    {
        Cache::forget('dashboard:stats');
        Cache::forget('dashboard:charts');
    }
}
