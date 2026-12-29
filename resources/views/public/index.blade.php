@extends('layouts.app')

@section('title', __('storefront.nav.home'))

@section('content')
    <section class="overflow-hidden rounded-3xl border border-emerald-100 bg-gradient-to-br from-emerald-50 via-white to-amber-50 px-5 py-12 shadow-sm sm:px-10 md:py-16">
        <div class="max-w-3xl">
            <p class="mb-3 text-sm font-bold tracking-wide text-emerald-800">{{ __('storefront.brand') }} <span lang="en">Khalo</span></p>
            <h1 class="text-3xl font-extrabold leading-tight text-slate-950 sm:text-5xl">{{ __('storefront.home.title') }}</h1>
            <p class="mt-4 max-w-2xl text-base leading-8 text-slate-700 sm:text-lg">{{ __('storefront.home.intro') }}</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a class="button button-primary" href="{{ route('products.index') }}">{{ __('storefront.home.browse', ['count' => $numofproducts]) }}</a>
                <a class="button button-quiet" href="{{ route('blogs.index') }}">{{ __('storefront.nav.blog') }}</a>
            </div>
        </div>
        <div class="store-hero-art" aria-hidden="true">
            <img src="{{ asset('images/storefront-still-life.svg') }}" alt="" width="720" height="480" fetchpriority="high">
        </div>
    </section>

    <section class="mt-12" aria-labelledby="featured-products-heading">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-sm font-bold text-emerald-800">{{ __('storefront.catalog.featured') }}</p>
                <h2 id="featured-products-heading" class="mt-1 text-2xl font-extrabold text-slate-950">{{ __('storefront.home.featured_title') }}</h2>
            </div>
            <a class="font-bold underline" href="{{ route('products.index') }}">{{ __('storefront.home.see_all') }}</a>
        </div>

        @if($topRatedProducts->isNotEmpty())
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($topRatedProducts as $product)
                    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                        <a class="block" href="{{ route('products.show', $product) }}">
                            <x-image-fallback :src="$product->image?->url" :alt="$product->name" kind="product" class="h-52 w-full bg-slate-50 object-contain p-3" />
                            <div class="p-4">
                                <h3 class="line-clamp-2 text-lg font-bold text-slate-950">{{ $product->name }}</h3>
                                @if($product->short_description)<p class="mt-2 line-clamp-2 text-sm text-slate-600">{{ $product->short_description }}</p>@endif
                                <p class="mt-4 font-extrabold text-emerald-900"><bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($product->price) }}</bdi></p>
                            </div>
                        </a>
                    </article>
                @endforeach
            </div>
        @else
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600">
                <p>{{ __('storefront.catalog.no_products') }}</p>
                <a class="mt-3 inline-block font-bold underline" href="{{ route('products.index') }}">{{ __('storefront.home.browse_short') }}</a>
            </div>
        @endif
    </section>

    @if($describeCoupon->isNotEmpty())
        <section class="mt-12" aria-labelledby="offers-heading">
            <div class="mb-5">
                <p class="text-sm font-bold text-amber-800">{{ __('storefront.home.offers_eyebrow') }}</p>
                <h2 id="offers-heading" class="mt-1 text-2xl font-extrabold text-slate-950">{{ __('storefront.home.offers_title') }}</h2>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach($describeCoupon as $coupon)
                    <article class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
                        <p class="font-bold text-slate-900">{{ $coupon->description ?: __('storefront.home.offer_details') }}</p>
                        <p class="mt-2 text-sm text-slate-600">{{ __('storefront.home.offer_code') }}: <bdi dir="ltr" class="font-mono font-bold">{{ $coupon->code }}</bdi></p>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if($customerReviews->isNotEmpty())
        <section class="mt-12" aria-labelledby="customer-reviews-heading">
            <h2 id="customer-reviews-heading" class="mb-5 text-2xl font-extrabold text-slate-950">{{ __('storefront.home.reviews_title') }}</h2>
            <div class="grid gap-3 md:grid-cols-2">
                @foreach($customerReviews->take(4) as $review)
                    <blockquote class="rounded-2xl border border-slate-200 bg-white p-5">
                        <p class="font-bold text-slate-900">{{ $review->product?->name }}</p>
                        <p class="mt-1 text-sm text-amber-800">{{ __('storefront.home.rating') }} <bdi dir="ltr">{{ $review->rating }}/5</bdi></p>
                        @if($review->comment)<p class="mt-3 text-slate-700">{{ $review->comment }}</p>@endif
                    </blockquote>
                @endforeach
            </div>
        </section>
    @endif
@endsection
