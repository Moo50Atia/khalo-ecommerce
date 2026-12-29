@extends('layouts.app')

@section('title', __('admin.titles.dashboard'))

@section('style')
<style>
    .stat-card { @apply bg-white rounded-lg shadow-md p-6 border-l-4; }
    .stat-card.orders { @apply border-l-blue-500; }
    .stat-card.products { @apply border-l-green-500; }
    .stat-card.users { @apply border-l-purple-500; }
    .stat-card.revenue { @apply border-l-yellow-500; }
    .stat-number { @apply text-3xl font-bold text-gray-800; }
    .stat-label { @apply text-sm font-medium text-gray-600; }
    .stat-change { @apply text-sm font-medium; }
    .stat-change.positive { @apply text-green-600; }
    .stat-change.negative { @apply text-red-600; }
    .chart-container { @apply bg-white rounded-lg shadow-md p-6; }
    .quick-action { @apply bg-white rounded-lg shadow-md p-4 hover:shadow-lg transition-shadow cursor-pointer; }
    .recent-item { @apply flex items-center justify-between py-3 border-b border-gray-100 last:border-b-0; }
</style>
@endsection

@section('content')
<div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">لوحة التحكم</h1>
            <p class="text-gray-600 mt-2">مرحباً بك في لوحة إدارة المتجر الإلكتروني</p>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Total Orders -->
            <div class="stat-card orders">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="stat-label">إجمالي الطلبات</p>
                        <p class="stat-number">{{ $totalOrders ?? 0 }}</p>
                        <p class="stat-change positive">+{{ $newOrders ?? 0 }} جديد</p>
                    </div>
                    <div class="text-blue-500">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Total Products -->
            <div class="stat-card products">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="stat-label">إجمالي المنتجات</p>
                        <p class="stat-number">{{ $totalProducts ?? 0 }}</p>
                        <p class="stat-change positive">+{{ $newProducts ?? 0 }} جديد</p>
                    </div>
                    <div class="text-green-500">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Total Users -->
            <div class="stat-card users">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="stat-label">إجمالي المستخدمين</p>
                        <p class="stat-number">{{ $totalUsers ?? 0 }}</p>
                        <p class="stat-change positive">+{{ $newUsers ?? 0 }} جديد</p>
                    </div>
                    <div class="text-purple-500">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Total Revenue -->
            <div class="stat-card revenue">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="stat-label">إجمالي الإيرادات</p>
                        <p class="stat-number"><bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($totalRevenue ?? 0) }}</bdi></p>
                        <p class="stat-change positive">+{{ $revenueGrowth ?? 0 }}% هذا الشهر</p>
                    </div>
                    <div class="text-yellow-500" aria-hidden="true">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 19V5m0 14h16M8 15v-3m4 3V8m4 7V5m4 10v-5"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts and Analytics -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            @foreach([['إحصائيات الطلبات', $monthlyOrders, 'orders'], ['الإيرادات الشهرية', $monthlyRevenue, 'revenue']] as [$heading, $series, $field])
                <section class="chart-container">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">{{ $heading }}</h3>
                    <ul class="space-y-2">
                        @forelse($series as $entry)
                            <li class="flex justify-between gap-4"><span>{{ $entry['month'] }}</span><strong>@if($field === 'revenue')<bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($entry[$field]) }}</bdi>@else{{ number_format($entry[$field], 0) }}@endif</strong></li>
                        @empty
                            <li>لا توجد بيانات</li>
                        @endforelse
                    </ul>
                </section>
            @endforeach
        </div>

        <!-- Additional Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <!-- Orders by Status -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">الطلبات حسب الحالة</h3>
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">قيد الانتظار</span>
                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                            {{ $ordersByStatus['pending'] ?? 0 }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">قيد المعالجة</span>
                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                            {{ $ordersByStatus['processing'] ?? 0 }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">مكتمل</span>
                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                            {{ $ordersByStatus['completed'] ?? 0 }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">ملغي</span>
                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                            {{ $ordersByStatus['cancelled'] ?? 0 }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Top Products -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">أفضل المنتجات مبيعاً</h3>
                <div class="space-y-3">
                    @forelse($topProducts ?? [] as $product)
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <x-image-fallback :src="$product->image?->url" :alt="$product->name ?? 'منتج'" class="w-8 h-8 rounded" />
                            <span class="text-sm font-medium text-gray-800">{{ Str::limit($product->name ?? 'منتج غير معروف', 20) }}</span>
                        </div>
                        <span class="text-sm text-gray-600">{{ $product->order_items_count ?? 0 }} طلب</span>
                    </div>
                    @empty
                    <div class="text-center py-4">
                        <p class="text-gray-500 text-sm">لا توجد بيانات متاحة</p>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Quick Actions and Recent Activity -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Quick Actions -->
            <div class="space-y-4">
                <h3 class="text-lg font-semibold text-gray-800">إجراءات سريعة</h3>
                
                <div class="quick-action" onclick="window.location.href='{{ route('admin.products.create') }}'">
                    <div class="flex items-center space-x-3">
                        <div class="text-green-500">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="font-medium text-gray-800">إضافة منتج جديد</p>
                            <p class="text-sm text-gray-600">إضافة منتج جديد للمتجر</p>
                        </div>
                    </div>
                </div>

                <div class="quick-action" onclick="window.location.href='{{ route('admin.orders.index') }}'">
                    <div class="flex items-center space-x-3">
                        <div class="text-blue-500">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="font-medium text-gray-800">إدارة الطلبات</p>
                            <p class="text-sm text-gray-600">عرض وإدارة جميع الطلبات</p>
                        </div>
                    </div>
                </div>

                <div class="quick-action" onclick="window.location.href='{{ route('admin.users.index') }}'">
                    <div class="flex items-center space-x-3">
                        <div class="text-purple-500">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="font-medium text-gray-800">إدارة المستخدمين</p>
                            <p class="text-sm text-gray-600">عرض وإدارة المستخدمين</p>
                        </div>
                    </div>
                </div>

                
            </div>

            <!-- Recent Orders -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">أحدث الطلبات</h3>
                <div class="space-y-3">
                    @forelse($recentOrders ?? [] as $order)
                    <div class="recent-item">
                        <div>
                            <p class="font-medium text-gray-800"><bdi dir="ltr">#{{ $order->order_number }}</bdi></p>
                            <p class="text-sm text-gray-600">{{ $order->user->name ?? 'عميل غير معروف' }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-medium text-gray-800"><bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($order->grand_total ?? 0) }}</bdi></p>
                            @php($displayStatus = $order->lifecycle_status ?? $order->status)
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full 
                                {{ in_array($displayStatus, ['pending', 'awaiting_approval']) ? 'bg-yellow-100 text-yellow-800' :
                                   ($displayStatus === 'delivered' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800') }}">
                                {{ ['pending' => 'بانتظار الموافقة', 'awaiting_approval' => 'بانتظار الموافقة', 'processing' => 'قيد التجهيز', 'preparing' => 'قيد التجهيز', 'ready_for_delivery' => 'جاهز للتوصيل', 'shipped' => 'تم الشحن', 'delivered' => 'تم التسليم', 'completed' => 'مكتمل', 'cancelled' => 'ملغي', 'rejected' => 'مرفوض'][$displayStatus] ?? 'غير معروف' }}
                            </span>
                        </div>
                    </div>
                    @empty
                    <div class="text-center py-8">
                        <p class="text-gray-500">لا توجد طلبات حديثة</p>
                    </div>
                    @endforelse
                </div>
                <div class="mt-4 text-center">
                    <a href="{{ route('admin.orders.index') }}" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                        عرض جميع الطلبات →
                    </a>
                </div>
            </div>

            <!-- Recent Products -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">أحدث المنتجات</h3>
                <div class="space-y-3">
                    @forelse($recentProducts ?? [] as $product)
                    <div class="recent-item">
                        <div class="flex items-center space-x-3">
                            <x-image-fallback :src="$product->image?->url" :alt="$product->name ?? 'منتج'" class="w-10 h-10 rounded" />
                            <div>
                                <p class="font-medium text-gray-800">{{ Str::limit($product->name ?? 'منتج غير معروف', 20) }}</p>
                                <p class="text-sm text-gray-600"><bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($product->price ?? 0) }}</bdi></p>
                            </div>
                        </div>
                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full 
                            {{ $product->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                            {{ $product->is_active ? 'متوفر' : 'غير متوفر' }}
                        </span>
                    </div>
                    @empty
                    <div class="text-center py-8">
                        <p class="text-gray-500">لا توجد منتجات حديثة</p>
                    </div>
                    @endforelse
                </div>
                <div class="mt-4 text-center">
                    <a href="{{ route('admin.products.index') }}" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                        عرض جميع المنتجات →
                    </a>
                </div>
            </div>
        </div>

        <!-- System Status -->
        <div class="mt-8 bg-white rounded-lg shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">حالة النظام</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="text-center">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-2">
                        <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <p class="font-medium text-gray-800">المتجر يعمل</p>
                    <p class="text-sm text-gray-600">جميع الأنظمة تعمل بشكل طبيعي</p>
                </div>
                
                <div class="text-center">
                    <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-2">
                        <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <p class="font-medium text-gray-800">آخر تحديث</p>
                    <p class="text-sm text-gray-600"><bdi dir="ltr">{{ now()->format('d/m/Y H:i') }}</bdi></p>
                </div>
                
                <div class="text-center">
                    <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-2">
                        <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    </div>
                    <p class="font-medium text-gray-800">إحصائيات</p>
                    <p class="text-sm text-gray-600">تم تحديث البيانات</p>
                </div>
            </div>
        </div>
    </div>
@endsection
