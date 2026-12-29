@extends('layouts.app')

@section('title', __('admin.titles.order_details'))

@section('content')
@php
    $effectiveStatus = $order->lifecycle_status ?? $order->status;
    $statusLabel = __('orders.statuses.' . $effectiveStatus);
@endphp

<div dir="rtl" class="container mx-auto px-4 py-8 text-right">
    @if(session('success'))
        <div class="mb-6 rounded border border-green-300 bg-green-100 p-4 text-green-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-6 rounded border border-red-300 bg-red-100 p-4 text-red-800">{{ session('error') }}</div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">طلب <bdi dir="ltr">#{{ $order->order_number }}</bdi></h1>
            <p class="text-gray-600">تاريخ الإرسال: <bdi dir="ltr">{{ $order->created_at?->format('d/m/Y H:i') }}</bdi></p>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('admin.orders.index') }}" class="rounded border px-4 py-2">العودة للطلبات</a>
            <a href="{{ route('admin.orders.edit', $order) }}" class="rounded border px-4 py-2">تعديل الملاحظات</a>
            <button onclick="window.print()" type="button" class="rounded bg-gray-800 px-4 py-2 text-white">{{ __('orders.actions.print_summary') }}</button>
        </div>
    </div>

    <div class="grid gap-6 md:grid-cols-2">
        <section class="rounded bg-white p-6 shadow">
            <h2 class="mb-3 text-lg font-semibold">بيانات العميل والحالة</h2>
            <p>{{ $order->user?->name ?? 'عميل غير معروف' }}</p>
            <p class="text-gray-600" dir="ltr">{{ $order->user?->email }}</p>
            <p class="mt-3">الحالة الحالية: <strong>{{ $statusLabel }}</strong></p>
            <p class="text-sm text-gray-600">الدفع: {{ $order->payment_method ?? 'مؤجل / لم يُحدد' }}</p>
        </section>

        <section class="rounded bg-white p-6 shadow">
            <h2 class="mb-3 text-lg font-semibold">عنوان التوصيل</h2>
            <p>{{ is_array($order->shipping_address) ? ($order->shipping_address['address'] ?? '') : $order->shipping_address }}</p>
            @if(is_array($order->shipping_address) && !empty($order->shipping_address['phone']))
                <p class="mt-2 text-sm text-gray-600"><bdi dir="ltr">{{ $order->shipping_address['phone'] }}</bdi></p>
            @endif
        </section>
    </div>

    <section class="mt-6 rounded bg-white p-6 shadow">
        <h2 class="mb-4 text-lg font-semibold">إدارة دورة حياة الطلب</h2>
        <div class="flex flex-wrap gap-3">
            @if($effectiveStatus === 'awaiting_approval')
                <form method="POST" action="{{ route('admin.orders.approve', $order->id) }}">
                    @csrf
                    <button type="submit" class="rounded bg-green-600 px-4 py-2 font-semibold text-white">{{ __('orders.actions.approve') }}</button>
                </form>

                <form method="POST" action="{{ route('admin.orders.reject', $order->id) }}" class="flex flex-wrap gap-2">
                    @csrf
                    <input name="reason" required placeholder="سبب الرفض" class="rounded border px-3 py-2">
                    <button type="submit" class="rounded bg-red-600 px-4 py-2 font-semibold text-white">{{ __('orders.actions.reject') }}</button>
                </form>
            @endif

            @if($effectiveStatus === 'preparing')
                <form method="POST" action="{{ route('admin.orders.advance', $order->id) }}">
                    @csrf
                    <input type="hidden" name="status" value="ready_for_delivery">
                    <button type="submit" class="rounded bg-indigo-600 px-4 py-2 font-semibold text-white">{{ __('orders.actions.mark_ready') }}</button>
                </form>
            @endif

            @if($effectiveStatus === 'ready_for_delivery')
                <form method="POST" action="{{ route('admin.orders.advance', $order->id) }}">
                    @csrf
                    <input type="hidden" name="status" value="shipped">
                    <button type="submit" class="rounded bg-indigo-600 px-4 py-2 font-semibold text-white">{{ __('orders.actions.mark_shipped') }}</button>
                </form>
            @endif

            @if($effectiveStatus === 'shipped')
                <form method="POST" action="{{ route('admin.orders.advance', $order->id) }}">
                    @csrf
                    <input type="hidden" name="status" value="delivered">
                    <button type="submit" class="rounded bg-green-700 px-4 py-2 font-semibold text-white">{{ __('orders.actions.mark_delivered') }}</button>
                </form>
            @endif

            @if(in_array($effectiveStatus, ['awaiting_approval', 'preparing', 'ready_for_delivery'], true))
                <form method="POST" action="{{ route('admin.orders.cancel', $order->id) }}" class="flex flex-wrap gap-2">
                    @csrf
                    <input name="reason" placeholder="سبب الإلغاء" class="rounded border px-3 py-2">
                    <button type="submit" class="rounded bg-amber-600 px-4 py-2 font-semibold text-white">{{ __('orders.actions.cancel') }}</button>
                </form>
            @endif
        </div>
    </section>

    <section class="mt-6 overflow-hidden rounded bg-white shadow">
        <h2 class="p-6 text-lg font-semibold">المنتجات</h2>
        <table class="w-full text-right">
            <thead class="bg-gray-50">
                <tr>
                    <th class="p-3">المنتج</th>
                    <th class="p-3">الكمية</th>
                    <th class="p-3">سعر الوحدة</th>
                    <th class="p-3">الإجمالي الفرعي</th>
                </tr>
            </thead>
            <tbody>
                @forelse($order->items as $item)
                    <tr class="border-t">
                        <td class="p-3">{{ $item->product?->name ?? 'منتج مؤرشف' }}</td>
                        <td class="p-3">{{ $item->quantity }}</td>
                        <td class="p-3"><bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($item->price) }}</bdi></td>
                        <td class="p-3"><bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp((float) $item->price * $item->quantity) }}</bdi></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-gray-500">لا توجد عناصر في هذا الطلب.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t p-6 text-left font-semibold">الإجمالي: <bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($order->grand_total) }}</bdi></div>
    </section>

    <section class="mt-6 overflow-hidden rounded bg-white shadow">
        <h2 class="p-6 text-lg font-semibold">سجل تغييرات الحالة</h2>
        <table class="w-full text-right">
            <thead class="bg-gray-50">
                <tr>
                    <th class="p-3">من</th>
                    <th class="p-3">إلى</th>
                    <th class="p-3">ملاحظات</th>
                    <th class="p-3">التاريخ</th>
                </tr>
            </thead>
            <tbody>
                @forelse($order->statusHistory as $history)
                    <tr class="border-t">
                        <td class="p-3">{{ $history->from_status ? __('orders.statuses.' . $history->from_status) : '—' }}</td>
                        <td class="p-3">{{ __('orders.statuses.' . $history->to_status) }}</td>
                        <td class="p-3">{{ $history->notes ?? '—' }}</td>
                        <td class="p-3"><bdi dir="ltr">{{ $history->created_at?->format('d/m/Y H:i') }}</bdi></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-gray-500">لا يوجد سجل تغييرات بعد.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</div>
@endsection
