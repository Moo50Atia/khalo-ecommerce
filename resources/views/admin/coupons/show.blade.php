@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-2xl space-y-5 rounded bg-white p-6 shadow-sm">
        <a class="underline" href="{{ route('admin.coupons.index') }}">All coupons</a>
        <h1 class="text-2xl font-bold">{{ $coupon->code }}</h1>
        <p>{{ $coupon->description }}</p>
        <p>{{ $coupon->is_active ? 'Active' : 'Inactive' }}</p>
        <a class="block underline" href="{{ route('admin.coupons.edit', $coupon) }}">Edit coupon</a>
    </div>
@endsection
