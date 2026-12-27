@extends('layouts.app')

@section('title', __('storefront.catalog.title'))

@section('content')
    <header class="mb-7">
        <p class="text-sm font-bold text-emerald-800">{{ __('storefront.brand') }} <span lang="en">Khalo</span></p>
        <h1 class="mt-1 text-3xl font-extrabold text-slate-950">{{ __('storefront.catalog.title') }}</h1>
        <p class="mt-2 max-w-2xl text-slate-600">{{ __('storefront.catalog.intro') }}</p>
    </header>

    <form action="{{ route('product.search') }}" method="GET" class="mb-8 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-[minmax(0,1fr)_12rem_auto] sm:items-end" role="search">
        <div>
            <label for="catalog-search" class="field-label">{{ __('storefront.catalog.search_label') }}</label>
            <input id="catalog-search" class="form-control" type="search" name="search" maxlength="255" value="{{ request('search') }}" placeholder="{{ __('storefront.catalog.search_placeholder') }}">
        </div>
        <div>
            <label for="max-price" class="field-label">{{ __('storefront.catalog.max_price') }} <span class="font-normal text-slate-500">({{ __('storefront.currency') }})</span></label>
            <input id="max-price" class="form-control" type="number" min="0" step="0.01" inputmode="decimal" name="max_price" value="{{ request('max_price') }}">
        </div>
        <div class="flex gap-2">
            <button class="button button-primary" type="submit">{{ __('storefront.catalog.search') }}</button>
            @if(request()->filled('search') || request()->filled('max_price'))
                <a class="button button-quiet" href="{{ route('products.index') }}">{{ __('storefront.catalog.clear_search') }}</a>
            @endif
        </div>
    </form>

    <div class="mb-4 flex items-center justify-between gap-3">
        <p class="text-sm text-slate-600">{{ __('storefront.catalog.results_count', ['count' => $products->total()]) }}</p>
    </div>

    @if($products->isNotEmpty())
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($products as $product)
                <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <a class="block h-full" href="{{ route('products.show', $product) }}" aria-label="{{ __('storefront.catalog.view_product') }}: {{ $product->name }}">
                        <x-image-fallback :src="$product->image?->url" :alt="$product->name" kind="product" class="h-52 w-full bg-slate-50 object-contain p-3" />
                        <div class="flex min-h-36 flex-col p-4">
                            <h2 class="line-clamp-2 text-lg font-bold leading-7 text-slate-950">{{ $product->name }}</h2>
                            @if($product->short_description)
                                <p class="mt-2 line-clamp-2 text-sm text-slate-600">{{ $product->short_description }}</p>
                            @endif
                            <div class="mt-auto flex items-center justify-between gap-3 pt-4">
                                <strong class="text-lg text-emerald-900"><bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($product->price) }}</bdi></strong>
                                <span class="text-sm font-semibold underline">{{ __('storefront.catalog.view_product') }}</span>
                            </div>
                        </div>
                    </a>
                </article>
            @endforeach
        </div>
        <nav class="mt-8" aria-label="{{ __('storefront.catalog.pagination') }}">{{ $products->withQueryString()->links() }}</nav>
    @else
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center" aria-live="polite">
            <h2 class="text-xl font-bold text-slate-900">{{ __('storefront.catalog.no_products_title') }}</h2>
            <p class="mt-2 text-slate-600">{{ __('storefront.catalog.no_products') }}</p>
            @if(request()->filled('search') || request()->filled('max_price'))
                <a class="button button-quiet mt-5" href="{{ route('products.index') }}">{{ __('storefront.catalog.clear_search') }}</a>
            @endif
        </section>
    @endif
@endsection
