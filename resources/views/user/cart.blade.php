@extends('layouts.app')

@section('content')
<main class="mx-auto max-w-5xl px-4 py-10">
    <h1 class="mb-6 text-3xl font-bold">سلة التسوق</h1>
    @if(session('done'))<p class="mb-4 rounded bg-green-100 p-3 text-green-800">{{ session('done') }}</p>@endif
    @if(session('error'))<p class="mb-4 rounded bg-red-100 p-3 text-red-800">{{ session('error') }}</p>@endif
    @if($errors->any())<div class="mb-4 rounded bg-red-100 p-3 text-red-800">{{ $errors->first() }}</div>@endif

    <form id="cartForm" method="POST" action="{{ route('user.cart.update', $order->id) }}" class="space-y-4">
        @csrf @method('PUT')
        @foreach($order->items as $item)
            <article class="cart-item flex flex-wrap items-center gap-4 rounded-lg border bg-white p-4">
                @if($item->product?->image?->url)
                    <img src="{{ asset('storage/'.$item->product->image->url) }}" alt="{{ $item->product->name }}" class="h-20 w-20 rounded object-cover">
                @endif
                <div class="min-w-40 flex-1">
                    <h2 class="font-semibold">{{ $item->product?->name ?? 'Product unavailable' }}</h2>
                    @if($item->variant)<p class="text-sm text-gray-600">{{ $item->variant->option_name }}: {{ $item->variant->option_value }}</p>@endif
                    <p class="text-sm text-gray-700">{{ number_format($item->price, 2) }} ج.م لكل قطعة</p>
                </div>
                <label class="text-sm">الكمية
                    <input class="quantity-input mt-1 block w-24 rounded border p-2" type="number" min="1" max="99" name="items[{{ $item->id }}][quantity]" value="{{ $item->quantity }}">
                </label>
                <p class="font-semibold" data-price="{{ $item->price }}">{{ number_format($item->price * $item->quantity, 2) }} ج.م</p>
                <button type="submit" form="delete-{{ $item->id }}" class="text-red-700 underline">حذف</button>
            </article>
        @endforeach
        <div class="flex flex-wrap items-center justify-between gap-4 border-t pt-5">
            <p class="text-xl font-bold">الإجمالي: <span id="total">{{ number_format($total, 2) }}</span> ج.م</p>
            <div class="flex gap-3">
                <button class="rounded bg-gray-800 px-5 py-3 text-white" type="submit">تحديث السلة</button>
                <a class="rounded bg-indigo-600 px-5 py-3 text-white" href="{{ route('user.checkout', $order->id) }}">متابعة لإتمام الطلب</a>
            </div>
        </div>
    </form>
    @foreach($order->items as $item)
        <form id="delete-{{ $item->id }}" method="POST" action="{{ route('user.cart.item.delete', $item->id) }}" class="hidden">@csrf @method('DELETE')</form>
    @endforeach
</main>
@endsection

@section('script')
<script>
document.querySelectorAll('.quantity-input').forEach((input) => input.addEventListener('input', () => {
    let total = 0;
    document.querySelectorAll('.cart-item').forEach((row) => {
        const price = Number(row.querySelector('[data-price]').dataset.price) || 0;
        const quantity = Number(row.querySelector('.quantity-input').value) || 0;
        total += price * quantity;
    });
    document.querySelector('#total').textContent = total.toFixed(2);
}));
</script>
@endsection
