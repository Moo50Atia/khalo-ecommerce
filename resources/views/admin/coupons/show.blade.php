@extends('layouts.app')

@section('title', __('admin.titles.coupon_details'))

@section('content')
    <div class="mx-auto max-w-2xl space-y-5 rounded bg-white p-6 shadow-sm">
        <a class="underline" href="{{ route('admin.coupons.index') }}">كل كوبونات الخصم</a>
        <h1 class="text-2xl font-bold"><bdi dir="ltr">{{ $coupon->code }}</bdi></h1>
        <p>{{ $coupon->description }}</p>
        <p>{{ $coupon->is_active ? 'نشط' : 'غير نشط' }}</p>
        <a class="block underline" href="{{ route('admin.coupons.edit', $coupon) }}">تعديل الكوبون</a>
    </div>
@endsection
