@extends('layouts.app')

@section('title', __('storefront.account.wishlist_title'))

@section('content')
    <header class="mb-7">
        <p class="text-sm font-bold text-emerald-800">{{ __('storefront.nav.account') }}</p>
        <h1 class="mt-1 text-3xl font-extrabold text-slate-950">{{ __('storefront.account.wishlist_title') }}</h1>
        <p class="mt-2 text-slate-600">{{ __('storefront.account.wishlist_intro') }}</p>
    </header>

    @if($wishlists->isNotEmpty())
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($wishlists as $wishlist)
                @php($product = $wishlist->product)
                @if($product)
                    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <a href="{{ route('products.show', $product->id) }}" class="block">
                            <x-image-fallback :src="$product->image?->url" :alt="$product->name" kind="product" class="h-52 w-full bg-slate-50 object-contain p-3" />
                            <div class="p-4">
                                <h2 class="text-lg font-bold text-slate-950">{{ $product->name }}</h2>
                                @if($product->short_description)<p class="mt-2 line-clamp-2 text-sm text-slate-600">{{ $product->short_description }}</p>@endif
                                <p class="mt-4 font-extrabold text-emerald-900"><bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($product->price) }}</bdi></p>
                            </div>
                        </a>
                        <div class="flex items-center justify-between border-t border-slate-100 p-4">
                            <a class="font-bold underline" href="{{ route('products.show', $product->id) }}">{{ __('storefront.catalog.view_product') }}</a>
                            <form method="POST" action="{{ route('user.wishlist.delete') }}">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <button class="button button-quiet text-red-800" type="submit">{{ __('storefront.account.remove') }}</button>
                            </form>
                        </div>
                    </article>
                @endif
            @endforeach
        </div>
    @else
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white p-9 text-center" aria-live="polite">
            <h2 class="text-xl font-bold text-slate-950">{{ __('storefront.account.wishlist_empty_title') }}</h2>
            <p class="mt-2 text-slate-600">{{ __('storefront.account.wishlist_empty') }}</p>
            <a class="button button-primary mt-5" href="{{ route('products.index') }}">{{ __('storefront.account.browse_products') }}</a>
        </section>
    @endif
@endsection
