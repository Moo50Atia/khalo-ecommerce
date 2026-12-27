@extends('layouts.app')

@section('content')
    <h1 class="text-2xl font-semibold">مرحباً، {{ $user->name }}</h1>
    <a href="{{ route('user.wishlist') }}" class="underline">المفضلة ({{ $wishlistCount }})</a>
    <h2 class="mt-6 text-xl">الطلبات الأخيرة</h2>
    @forelse($recentOrders as $order)
        <a class="block py-2 underline" href="{{ route('user.order-details', $order->id) }}">
            {{ $order->order_number }} · {{ __('orders.statuses.'.($order->lifecycle_status ?? $order->status)) }}
        </a>
    @empty
        <p>لا توجد طلبات بعد.</p>
    @endforelse
@endsection
