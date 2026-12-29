@extends('layouts.app')

@section('title', __('storefront.account.orders_title'))

@section('content')
    <header class="mb-7">
        <p class="text-sm font-bold text-emerald-800">{{ __('storefront.nav.account') }}</p>
        <h1 class="mt-1 text-3xl font-extrabold text-slate-950">{{ __('storefront.account.orders_title') }}</h1>
        <p class="mt-2 text-slate-600">{{ __('storefront.account.orders_intro') }}</p>
    </header>

    @if($orders->isNotEmpty())
        <div class="grid gap-3">
            @foreach($orders as $order)
                @php($effectiveStatus = $order->lifecycle_status ?? $order->status)
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold text-slate-500">{{ __('storefront.account.order_number') }}</p>
                            <p class="mt-1 text-lg font-extrabold text-slate-950"><bdi dir="ltr">#{{ $order->order_number }}</bdi></p>
                        </div>
                        <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-sm font-bold text-emerald-900">{{ data_get(__('orders.statuses'), $effectiveStatus, __('storefront.account.unknown_status')) }}</span>
                    </div>
                    <dl class="mt-4 grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold text-slate-500">{{ __('storefront.account.date') }}</dt>
                            <dd class="mt-1 text-sm text-slate-800"><bdi dir="ltr">{{ $order->created_at?->format('d/m/Y H:i') }}</bdi></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-slate-500">{{ __('storefront.account.total') }}</dt>
                            <dd class="mt-1 font-bold text-slate-900"><bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($order->grand_total) }}</bdi></dd>
                        </div>
                    </dl>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a class="button button-primary" href="{{ route('user.order-details', $order->id) }}">{{ __('storefront.account.details') }}</a>
                        <a class="button button-quiet" href="{{ route('user.orders.tracking', $order->id) }}">{{ __('storefront.account.tracking') }}</a>
                    </div>
                </article>
            @endforeach
        </div>
        <nav class="mt-7" aria-label="{{ __('storefront.account.order_pagination') }}">{{ $orders->links() }}</nav>
    @else
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white p-9 text-center" aria-live="polite">
            <h2 class="text-xl font-bold text-slate-950">{{ __('storefront.account.no_orders_title') }}</h2>
            <p class="mt-2 text-slate-600">{{ __('storefront.account.empty_order_history') }}</p>
            <a class="button button-primary mt-5" href="{{ route('products.index') }}">{{ __('storefront.account.browse_products') }}</a>
        </section>
    @endif
@endsection
