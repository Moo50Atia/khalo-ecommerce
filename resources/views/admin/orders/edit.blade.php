@extends('layouts.app')

@section('title', __('admin.titles.order_notes'))
@section('content')
<div class="container mx-auto max-w-3xl px-4 py-8" dir="rtl">
    <h1 class="mb-4 text-2xl font-bold">ملاحظات الطلب <bdi dir="ltr">{{ $order->order_number }}</bdi></h1>
    <p class="mb-4">لتغيير حالة الطلب استخدم إجراءات دورة الحياة في صفحة التفاصيل.</p>
    <form action="{{ route('admin.orders.update', $order) }}" method="POST" class="space-y-4 rounded bg-white p-6 shadow">
        @csrf
        @method('PUT')
        <label class="block">ملاحظات الموظف
            <textarea name="notes" rows="4" maxlength="1000" class="block w-full rounded border p-2">{{ old('notes', $order->notes) }}</textarea>
        </label>
        <a href="{{ route('admin.orders.show', $order) }}" class="rounded border px-4 py-2">إلغاء</a>
        <button type="submit" class="rounded bg-indigo-700 px-4 py-2 text-white">حفظ الملاحظات</button>
    </form>
</div>
@endsection
