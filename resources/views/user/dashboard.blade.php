@extends('layouts.app')

@section('title', __('storefront.account.dashboard_title'))

@section('content')
    <header class="rounded-3xl border border-emerald-100 bg-gradient-to-bl from-emerald-50 via-white to-amber-50 p-5 sm:p-8">
        <p class="text-sm font-bold text-emerald-800">{{ __('storefront.nav.account') }}</p>
        <h1 class="mt-1 text-3xl font-extrabold text-slate-950">{{ __('storefront.account.dashboard_title') }}</h1>
        <p class="mt-3 text-slate-700">{{ __('storefront.account.dashboard_intro', ['name' => $user->name]) }}</p>
        <div class="mt-5 flex flex-wrap gap-3">
            <a class="button button-primary" href="{{ route('products.index') }}">{{ __('storefront.account.browse_products') }}</a>
            <a class="button button-quiet" href="{{ route('user.wishlist') }}">{{ __('storefront.account.wishlist') }} <span class="nav-count" aria-label="{{ __('storefront.account.saved_count', ['count' => $wishlistCount]) }}">{{ $wishlistCount }}</span></a>
        </div>
    </header>

    <section class="mt-8" aria-labelledby="recent-orders-heading">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 id="recent-orders-heading" class="text-2xl font-extrabold text-slate-950">{{ __('storefront.account.recent_orders') }}</h2>
            @if($recentOrders->isNotEmpty())<a class="font-bold underline" href="{{ route('user.orders') }}">{{ __('storefront.account.view_orders') }}</a>@endif
        </div>

        @if($recentOrders->isNotEmpty())
            <div class="grid gap-3">
                @foreach($recentOrders as $order)
                    @php($effectiveStatus = $order->lifecycle_status ?? $order->status)
                    <article class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div>
                            <p class="font-bold text-slate-950">{{ __('storefront.account.order_number') }} <bdi dir="ltr">#{{ $order->order_number }}</bdi></p>
                            <p class="mt-1 text-sm text-slate-600"><bdi dir="ltr">{{ $order->created_at?->format('d/m/Y H:i') }}</bdi></p>
                        </div>
                        <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-sm font-bold text-emerald-900">{{ data_get(__('orders.statuses'), $effectiveStatus, __('storefront.account.unknown_status')) }}</span>
                        <a class="font-bold underline" href="{{ route('user.order-details', $order->id) }}">{{ __('storefront.account.details') }}</a>
                    </article>
                @endforeach
            </div>
        @else
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center">
                <p class="text-slate-600">{{ __('storefront.account.empty_orders') }}</p>
                <a class="button button-primary mt-4" href="{{ route('products.index') }}">{{ __('storefront.account.browse_products') }}</a>
            </div>
        @endif
    </section>
@endsection
