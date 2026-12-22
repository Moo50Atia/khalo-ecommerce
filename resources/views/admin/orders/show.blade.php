@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-6 flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Order {{ $order->order_number }}</h1>
            <p class="text-gray-600">Placed {{ $order->created_at?->format('Y-m-d H:i') }}</p>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('admin.orders.index') }}" class="rounded border px-4 py-2">Back to orders</a>
            <a href="{{ route('admin.orders.edit', $order) }}" class="rounded bg-indigo-600 px-4 py-2 text-white">Edit order</a>
        </div>
    </div>

    <div class="grid gap-6 md:grid-cols-2">
        <section class="rounded bg-white p-6 shadow">
            <h2 class="mb-3 text-lg font-semibold">Customer</h2>
            <p>{{ $order->user?->name ?? 'Unknown customer' }}</p>
            <p class="text-gray-600">{{ $order->user?->email }}</p>
            <p class="mt-3">Status: <strong>{{ ucfirst($order->status) }}</strong></p>
            <p>Payment: {{ ucfirst($order->payment_status ?? 'unpaid') }} · {{ $order->payment_method ?? 'Not set' }}</p>
        </section>
        <section class="rounded bg-white p-6 shadow">
            <h2 class="mb-3 text-lg font-semibold">Delivery address</h2>
            <p>{{ is_array($order->shipping_address) ? ($order->shipping_address['address'] ?? '') : $order->shipping_address }}</p>
        </section>
    </div>

    <section class="mt-6 overflow-hidden rounded bg-white shadow">
        <h2 class="p-6 text-lg font-semibold">Items</h2>
        <table class="w-full text-left">
            <thead class="bg-gray-50"><tr><th class="p-3">Product</th><th class="p-3">Quantity</th><th class="p-3">Unit price</th><th class="p-3">Subtotal</th></tr></thead>
            <tbody>
                @forelse($order->items as $item)
                    <tr class="border-t">
                        <td class="p-3">{{ $item->product?->name ?? 'Removed product' }}</td>
                        <td class="p-3">{{ $item->quantity }}</td>
                        <td class="p-3">{{ number_format((float) $item->price, 2) }}</td>
                        <td class="p-3">{{ number_format((float) $item->price * $item->quantity, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-gray-500">No items in this order.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t p-6 text-right font-semibold">Total: {{ number_format((float) $order->grand_total, 2) }}</div>
    </section>
</div>
@endsection
