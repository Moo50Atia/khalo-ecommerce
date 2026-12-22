@extends('layouts.app')

@section('content')
    <section class="my-8">
        <h1 class="text-3xl font-bold">{{ config('app.name') }}</h1>
        <a class="mt-4 inline-block rounded bg-gray-900 px-5 py-3 text-white" href="{{ route('products.index') }}">Browse products ({{ $numofproducts }})</a>
    </section>
    @if($topRatedProducts->isNotEmpty())
        <section class="my-8">
            <h2 class="mb-4 text-2xl font-semibold">Featured products</h2>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($topRatedProducts as $product)
                    <a class="rounded bg-white p-4 shadow-sm" href="{{ route('products.show', $product) }}">
                        @if($product->image)
                            <img class="h-48 w-full object-contain" src="{{ asset('storage/'.$product->image->url) }}" alt="">
                        @endif
                        <h3 class="font-semibold">{{ $product->name }}</h3>
                        <p>{{ number_format($product->price, 2) }}</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
    @if($describeCoupon->isNotEmpty())
        <h2 class="text-2xl font-semibold">Latest offers</h2>
        @foreach($describeCoupon as $coupon)
            <p class="my-2">{{ $coupon->code }} · {{ $coupon->description }}</p>
        @endforeach
    @endif
    @if($customerReviews->isNotEmpty())
        <h2 class="mt-8 text-2xl font-semibold">Customer reviews</h2>
        @foreach($customerReviews as $review)
            <blockquote class="my-4">{{ $review->product->name }} · {{ $review->rating }}/5
                <p>{{ $review->comment }}</p>
            </blockquote>
        @endforeach
    @endif
@endsection
