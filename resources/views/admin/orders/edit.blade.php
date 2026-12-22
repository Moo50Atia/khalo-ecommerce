@extends('layouts.app')

@section('content')
<div class="container mx-auto max-w-3xl px-4 py-8">
    <div class="mb-6">
        <h1 class="text-2xl font-bold">Update order {{ $order->order_number }}</h1>
        <a href="{{ route('admin.orders.show', $order) }}" class="text-indigo-600">Back to order details</a>
    </div>

    <form action="{{ route('admin.orders.update', $order) }}" method="POST" class="space-y-5 rounded bg-white p-6 shadow">
        @csrf
        @method('PUT')
        <div>
            <label for="status" class="mb-1 block font-medium">Order status</label>
            <select id="status" name="status" required class="w-full rounded border p-2">
                @foreach($cases as $case)
                    <option value="{{ $case->value }}" @selected(old('status', $order->status) === $case->value)>{{ $case->label() }}</option>
                @endforeach
            </select>
            @error('status')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="payment_status" class="mb-1 block font-medium">Payment status</label>
            <select id="payment_status" name="payment_status" class="w-full rounded border p-2">
                @foreach(['unpaid' => 'Unpaid', 'paid' => 'Paid', 'failed' => 'Failed'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('payment_status', $order->payment_status) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <label class="block"><span class="mb-1 block font-medium">Staff notes</span><textarea name="notes" rows="4" maxlength="1000" class="w-full rounded border p-2">{{ old('notes', $order->notes) }}</textarea></label>
        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.orders.show', $order) }}" class="rounded border px-4 py-2">Cancel</a>
            <button type="submit" class="rounded bg-indigo-600 px-4 py-2 text-white">Save changes</button>
        </div>
    </form>
</div>
@endsection
