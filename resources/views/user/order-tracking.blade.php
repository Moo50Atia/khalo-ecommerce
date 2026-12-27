@extends('layouts.app')

@section('title', __('storefront.account.tracking_title'))

@section('content')
    @php($effectiveStatus = $order->lifecycle_status ?? $order->status)
    @php($statusLabel = data_get(__('orders.statuses'), $effectiveStatus, __('storefront.account.unknown_status')))

    <header class="mb-7 flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-sm font-bold text-emerald-800">{{ __('storefront.account.orders_title') }}</p>
            <h1 class="mt-1 text-3xl font-extrabold text-slate-950">{{ __('storefront.account.tracking_title') }}</h1>
            <p class="mt-2 text-slate-600">{{ __('storefront.account.order_number') }} <bdi dir="ltr">#{{ $order->order_number }}</bdi></p>
        </div>
        <span class="rounded-full bg-emerald-50 px-4 py-2 text-sm font-bold text-emerald-900">{{ $statusLabel }}</span>
    </header>

    <section class="mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="tracking-history-heading">
        <h2 id="tracking-history-heading" class="text-xl font-extrabold text-slate-950">{{ __('storefront.account.status_history') }}</h2>
        <ol class="mt-5 grid gap-4">
            @forelse($order->statusHistory->sortBy('created_at') as $history)
                @php($historyLabel = data_get(__('orders.statuses'), $history->to_status, __('storefront.account.unknown_status')))
                <li class="relative rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <h3 class="font-bold text-slate-950">{{ $historyLabel }}</h3>
                        <time class="text-sm text-slate-500" datetime="{{ $history->created_at?->toIso8601String() }}"><bdi dir="ltr">{{ $history->created_at?->format('d/m/Y H:i') }}</bdi></time>
                    </div>
                    @if($history->notes)<p class="mt-2 text-sm leading-6 text-slate-700">{{ $history->notes }}</p>@endif
                    <p class="mt-2 text-xs text-slate-500">{{ __('storefront.account.updated_by') }}: {{ $history->changer?->name ?? __('storefront.account.system') }}</p>
                </li>
            @empty
                <li class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <h3 class="font-bold text-slate-950">{{ $statusLabel }}</h3>
                    <p class="mt-2 text-sm text-slate-600">{{ __('storefront.account.no_status_history') }}</p>
                    <time class="mt-2 block text-xs text-slate-500" datetime="{{ $order->updated_at?->toIso8601String() }}"><bdi dir="ltr">{{ $order->updated_at?->format('d/m/Y H:i') }}</bdi></time>
                </li>
            @endforelse
        </ol>
        <a class="button button-quiet mt-6" href="{{ route('user.orders') }}">{{ __('storefront.account.back_to_orders') }}</a>
    </section>
@endsection
