@extends('layouts.app')

@section('content')
    <h1 class="mb-4 text-xl font-semibold">{{ $product->name }}</h1>
    @php($available = $product->variants->contains(fn ($variant) => $variant->is_available && $variant->stock > 0))
    @if($available)
        <form action="{{ route('user.cart.store') }}" method="POST">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <label for="variant">الخيار</label>
            <select name="variant_id" id="variant" class="border p-2" required>
                @foreach($product->variants as $variant)
                    <option value="{{ $variant->id }}" @disabled(!$variant->is_available || $variant->stock < 1)>
                        {{ $variant->option_name }} · {{ $variant->option_value }}
                        (<bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($variant->price_modifier + $product->price) }}</bdi>)
                        @if(!$variant->is_available || $variant->stock < 1) — غير متاح @endif
                    </option>
                @endforeach
            </select>
            <button type="submit" class="mt-2 rounded bg-blue-700 px-4 py-2 text-white">إضافة للسلة</button>
        </form>
    @else
        <p>غير متاح في المخزون.</p>
    @endif
@endsection
