@extends('layouts.app')
@section('content')
    <h1 class="text-2xl font-semibold">Welcome, {{ $user->name }}</h1>
    <a href="{{ route('user.wishlist') }}" class="underline">Wishlist ({{ $wishlistCount }})</a>
    <h2 class="mt-6 text-xl">Recent orders</h2>
    @forelse($recentOrders as $order)
        <a class="block py-2 underline" href="{{ route('user.order-details', $order->id) }}">
            {{ $order->order_number }} · {{ $order->status }}
        </a>
    @empty
        <p>No orders yet.</p>
    @endforelse
@endsection
