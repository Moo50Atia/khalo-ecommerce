@extends('layouts.app')

@section('content')
    <a class="underline" href="{{ route('products.index') }}">All products</a>
    <article class="my-6 grid gap-8 rounded bg-white p-6 md:grid-cols-2">
        @if($product->image)
            <img class="w-full object-contain" src="{{ asset('storage/'.$product->image->url) }}" alt="{{ $product->name }}">
        @endif
        <div class="space-y-5">
            <h1 class="text-3xl font-bold">{{ $product->name }}</h1>
            <p>{{ $product->description }}</p>
            <p class="text-xl">{{ number_format($product->price, 2) }}</p>
            @guest
                <a class="underline" href="{{ route('login') }}">Sign in to shop</a>
            @else
                @if(auth()->user()->role === 'user')
                    @if($totalStock > 0)
                        <form action="{{ route('user.cart.store') }}" method="post" class="flex flex-wrap gap-3">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <select name="variant_id" aria-label="Product option" required>
                                @php($firstAvailableVariantId = $product->variants->first(fn ($variant) => $variant->stock > 0 && $variant->is_available)?->id)
                                @foreach($product->variants as $variant)
                                    <option value="{{ $variant->id }}" @disabled($variant->stock < 1 || !$variant->is_available) @selected($variant->id === $firstAvailableVariantId)>
                                        {{ $variant->option_name }} · {{ $variant->option_value }} — {{ number_format($product->price + $variant->price_modifier, 2) }}
                                        @if($variant->stock < 1 || !$variant->is_available)
                                            (غير متاح)
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            <button class="rounded bg-gray-900 px-4 py-2 text-white">Add to cart</button>
                        </form>
                    @else
                        <p>Out of stock</p>
                    @endif
                    <form method="post" action="{{ route('products.wishlist.add', $product) }}">
                        @csrf
                        <button class="underline">Add to wishlist</button>
                    </form>
                    <form method="post" action="{{ route('products.review.store', $product) }}" class="space-y-2">
                        @csrf
                        <label>Rating (1–5) <input type="number" min="1" max="5" name="rating" required></label>
                        <textarea name="comment" class="block w-full" aria-label="Comment" maxlength="1000"></textarea>
                        <button class="underline">Submit review</button>
                    </form>
                @endif
            @endguest
        </div>
    </article>
    @foreach($product->productReviews->where('is_approved', true) as $review)
        <p class="my-3">{{ $review->rating }}/5 · {{ $review->comment }}</p>
    @endforeach
@endsection
