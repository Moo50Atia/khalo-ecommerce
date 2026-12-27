<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\DashboardService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    public function dashboard()
    {
        $user = Auth::user();
        $data = $this->dashboardService->getAdminDashboard($user);

        $stats = $data['stats'];
        $productStats = $stats['products'];
        $orderStats = $stats['orders'];
        $userStats = $stats['users'];

        $charts = $data['charts'];
        $recent = $data['recent'];

        $monthlyData = collect($charts['monthly_orders']);

        $monthlyRevenue = $monthlyData->map(fn ($item) => [
            'month' => $item->label,
            'revenue' => $item->revenue,
        ]);

        $monthlyOrders = $monthlyData->map(fn ($item) => [
            'month' => $item->label,
            'orders' => $item->order_count,
        ]);

        $ordersByStatusRaw = collect($charts['orders_by_status'])->pluck('count', 'status')->toArray();
        $ordersByStatus = [
            'pending' => ($ordersByStatusRaw['pending'] ?? 0) + ($ordersByStatusRaw['awaiting_approval'] ?? 0),
            'processing' => ($ordersByStatusRaw['processing'] ?? 0) + ($ordersByStatusRaw['preparing'] ?? 0) + ($ordersByStatusRaw['ready_for_delivery'] ?? 0) + ($ordersByStatusRaw['shipped'] ?? 0),
            'completed' => $ordersByStatusRaw['delivered'] ?? ($ordersByStatusRaw['completed'] ?? 0),
            'cancelled' => ($ordersByStatusRaw['canceled'] ?? 0) + ($ordersByStatusRaw['cancelled'] ?? 0) + ($ordersByStatusRaw['rejected'] ?? 0),
        ];

        $recentOrders = $recent['recent_orders'];
        $recentProducts = $recent['recent_products'];
        $topProducts = Product::query()->forAdmin($user)->where('is_active', true)
            ->withAvg('productReviews', 'rating')->with('image')
            ->orderByDesc('product_reviews_avg_rating')->limit(5)->get();

        $totalCategories = Category::count();
        $totalOrders = $orderStats['total'];
        $totalProducts = $productStats['total'];
        $totalUsers = $userStats['total'];
        $totalRevenue = $orderStats['total_revenue'];

        $currentMonthRevenue = $monthlyData->last()->revenue ?? 0;
        $previousMonthRevenue = $monthlyData->slice(-2, 1)->first()->revenue ?? 0;

        $revenueGrowth = 0;
        if ($previousMonthRevenue > 0) {
            $revenueGrowth = round((($currentMonthRevenue - $previousMonthRevenue) / $previousMonthRevenue) * 100, 1);
        }

        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth()->toDateString();
        $endOfMonth = $now->copy()->toDateString();

        $newOrders = Order::query()->forAdmin($user)->whereDate('created_at', '>=', $startOfMonth)->whereDate('created_at', '<=', $endOfMonth)->count();
        $newProducts = Product::query()->forAdmin($user)->whereDate('created_at', '>=', $startOfMonth)->whereDate('created_at', '<=', $endOfMonth)->count();
        $newUsers = User::query()->forAdmin($user)->whereDate('created_at', '>=', $startOfMonth)->whereDate('created_at', '<=', $endOfMonth)->count();

        return view('admin.dashboard', compact(
            'orderStats',
            'productStats',
            'userStats',
            'totalCategories',
            'revenueGrowth',
            'newOrders',
            'newProducts',
            'newUsers',
            'recentOrders',
            'recentProducts',
            'ordersByStatus',
            'topProducts',
            'monthlyRevenue',
            'monthlyOrders',
            'totalOrders',
            'totalProducts',
            'totalUsers',
            'totalRevenue'
        ));
    }
}
