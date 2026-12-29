@extends('layouts.app')

@section('title', __('admin.titles.orders'))

@section('style')
<style>
    .order-card {
        transition: all 0.3s ease;
    }

    .order-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    }

    .stats-card {
        @apply bg-white rounded-lg shadow-md p-6 border-l-4;
    }

    .status-badge {
        @apply px-2 py-1 text-xs font-semibold rounded-full;
    }

    .pagination {
        @apply mt-8 flex justify-center;
    }
</style>
@endsection

@section('content')
<div class="container mx-auto px-4 py-8">
    <!-- Header -->
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">إدارة الطلبات</h1>
            <p class="text-gray-600">متابعة وإدارة طلبات العملاء وحالات الشحن</p>
        </div>

    </div>

    <!-- Statistics Grid -->
    @if(isset($statistics))
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="stats-card border-l-blue-500">
            <p class="text-sm font-medium text-gray-500">إجمالي الطلبات</p>
            <p class="text-2xl font-bold text-gray-900">{{ $statistics['total_orders'] ?? 0 }}</p>
        </div>
        <div class="stats-card border-l-yellow-500">
            <p class="text-sm font-medium text-gray-500">قيد المعالجة</p>
            <p class="text-2xl font-bold text-gray-900">{{ $statistics['processing_orders'] ?? 0 }}</p>
        </div>
        <div class="stats-card border-l-green-500">
            <p class="text-sm font-medium text-gray-500">مكتملة</p>
            <p class="text-2xl font-bold text-gray-900">{{ $statistics['completed_orders'] ?? 0 }}</p>
        </div>
        <div class="stats-card border-l-purple-500">
            <p class="text-sm font-medium text-gray-500">إجمالي الإيرادات</p>
            <p class="text-2xl font-bold text-gray-900"><bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($statistics['total_revenue'] ?? 0) }}</bdi></p>
        </div>
    </div>
    @endif

    <!-- Filters Section -->
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 mb-8">
        <form action="{{ route('admin.orders.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4">
            <div class="lg:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">بحث</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="رقم الطلب، اسم العميل..." class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">الحالة</label>
                <select name="status" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">الكل</option>
                    @foreach($statuses ?? [] as $key => $label)
                    <option value="{{ $key }}" {{ request('status') == $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">حالة الدفع</label>
                <select name="payment_status" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">الكل</option>
                    @foreach($paymentStatuses ?? [] as $key => $label)
                    <option value="{{ $key }}" {{ request('payment_status') == $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">من تاريخ</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">إلى تاريخ</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>
            <button type="submit" class="rounded bg-indigo-700 px-4 py-2 text-white">تصفية</button>
        </form>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <table class="w-full text-right">
            <thead class="bg-gray-50 border-b">
                <tr>
                    <th class="px-6 py-4 text-sm font-semibold text-gray-600">رقم الطلب</th>
                    <th class="px-6 py-4 text-sm font-semibold text-gray-600">العميل</th>
                    <th class="px-6 py-4 text-sm font-semibold text-gray-600">القيمة</th>
                    <th class="px-6 py-4 text-sm font-semibold text-gray-600">حالة الطلب</th>
                    <th class="px-6 py-4 text-sm font-semibold text-gray-600">حالة الدفع</th>
                    <th class="px-6 py-4 text-sm font-semibold text-gray-600">التاريخ</th>
                    <th class="px-6 py-4 text-sm font-semibold text-gray-600">الإجراءات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($orders as $order)
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4 font-mono font-bold text-blue-600"><bdi dir="ltr">#{{ $order->order_number }}</bdi></td>
                    <td class="px-6 py-4">
                        <div class="font-bold text-gray-900">{{ $order->user->name ?? 'عميل غير معروف' }}</div>
                        <div class="text-xs text-gray-400" dir="ltr">{{ $order->user->email ?? '' }}</div>
                    </td>
                    <td class="px-6 py-4 font-bold text-gray-900"><bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($order->grand_total) }}</bdi></td>
                    <td class="px-6 py-4">
                        @php $status = \App\Enums\OrderStatus::tryFrom($order->lifecycle_status ?? $order->status); @endphp
                        <span class="status-badge bg-blue-100 text-blue-800">{{ $status?->label() ?? $order->status }}</span>
                    </td>
                    <td class="px-6 py-4">
                        <span class="status-badge bg-gray-100 text-gray-800">{{ ['unpaid' => 'غير مدفوع', 'paid' => 'مدفوع', 'failed' => 'فشل الدفع'][$order->payment_status] ?? $order->payment_status }}</span>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-500"><bdi dir="ltr">{{ $order->created_at->format('d/m/Y H:i') }}</bdi></td>
                    <td class="px-6 py-4 text-right">
                        <div class="flex items-center gap-3">
                            <a href="{{ route('admin.orders.show', $order) }}" class="text-blue-600 hover:text-blue-900" title="عرض">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                            </a>
                            <a href="{{ route('admin.orders.edit', $order) }}" class="text-indigo-600 hover:text-indigo-900" title="تعديل">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-6 py-12 text-center text-gray-500">لا توجد طلبات مطابقة للبحث</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">
        {{ $orders->links() }}
    </div>
</div>
@endsection
