@extends('layouts.app')

@section('title', __('storefront.account.order_details'))

@section('content')
    @php($effectiveStatus = $order->lifecycle_status ?? $order->status)
    @php($statusLabel = data_get(__('orders.statuses'), $effectiveStatus, __('storefront.account.unknown_status')))
    @php($canCancel = $effectiveStatus === \App\Enums\OrderStatus::AWAITING_APPROVAL->value)

    <nav class="mb-5 text-sm text-slate-600" aria-label="{{ __('storefront.account.order_breadcrumb') }}">
        <a class="font-bold underline" href="{{ route('user.orders') }}">{{ __('storefront.account.orders_title') }}</a>
        <span aria-hidden="true"> / </span>
        <span>{{ __('storefront.account.order_details') }}</span>
    </nav>

    <header class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-sm font-bold text-emerald-800">{{ __('storefront.account.order_details') }}</p>
            <h1 class="mt-1 text-2xl font-extrabold text-slate-950 sm:text-3xl">{{ __('storefront.account.order_number') }} <bdi dir="ltr">#{{ $order->order_number }}</bdi></h1>
        </div>
        <span class="rounded-full bg-emerald-50 px-4 py-2 text-sm font-bold text-emerald-900">{{ $statusLabel }}</span>
    </header>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="grid content-start gap-4">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="order-info-heading">
                <h2 id="order-info-heading" class="text-xl font-extrabold text-slate-950">{{ __('storefront.account.order_information') }}</h2>
                <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-slate-500">{{ __('storefront.account.date') }}</dt>
                        <dd class="mt-1 font-semibold text-slate-900"><bdi dir="ltr">{{ $order->created_at?->format('d/m/Y H:i') }}</bdi></dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">{{ __('storefront.account.status') }}</dt>
                        <dd class="mt-1 font-semibold text-slate-900">{{ $statusLabel }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">{{ __('storefront.account.payment_status') }}</dt>
                        <dd class="mt-1 font-semibold text-slate-900">{{ __('storefront.account.payment_pending') }}</dd>
                    </div>
                </dl>

                <div class="mt-5 border-t border-slate-100 pt-5">
                    <h3 class="font-bold text-slate-950">{{ __('storefront.account.delivery_address') }}</h3>
                    @if(is_array($order->shipping_address))
                        <div class="mt-2 grid gap-1 text-sm text-slate-700">
                            @if(!empty($order->shipping_address['name']))<p>{{ $order->shipping_address['name'] }}</p>@endif
                            @if(!empty($order->shipping_address['address']) || !empty($order->shipping_address['street']))<p>{{ $order->shipping_address['address'] ?? $order->shipping_address['street'] }}</p>@endif
                            @if(!empty($order->shipping_address['governorate']) || !empty($order->shipping_address['city']))<p>{{ $order->shipping_address['governorate'] ?? '' }} {{ $order->shipping_address['city'] ?? '' }}</p>@endif
                            @if(!empty($order->shipping_address['phone']))<p><bdi dir="ltr">{{ $order->shipping_address['phone'] }}</bdi></p>@endif
                        </div>
                    @else
                        <p class="mt-2 text-sm text-slate-700">{{ $order->shipping_address ?: __('storefront.account.address_unavailable') }}</p>
                    @endif
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="ordered-items-heading">
                <h2 id="ordered-items-heading" class="text-xl font-extrabold text-slate-950">{{ __('storefront.account.items') }}</h2>
                <div class="mt-4 divide-y divide-slate-100">
                    @foreach($order_items as $item)
                        <article class="flex items-center gap-3 py-4 first:pt-0 last:pb-0">
                            <x-image-fallback :src="$item->product?->image?->url" :alt="$item->product?->name ?? __('storefront.account.archived_product')" kind="product" class="h-16 w-16 shrink-0 rounded-lg bg-slate-50 object-contain" />
                            <div class="min-w-0 flex-1">
                                <h3 class="font-bold text-slate-950">{{ $item->product?->name ?? $item->product_name ?? __('storefront.account.archived_product') }}</h3>
                                @if($item->variant_label)<p class="mt-1 text-sm text-slate-600">{{ $item->variant_label }}</p>@endif
                                <p class="mt-1 text-sm text-slate-600">{{ __('storefront.account.quantity') }}: <bdi dir="ltr">{{ $item->quantity }}</bdi></p>
                            </div>
                            <bdi class="shrink-0 font-bold text-slate-950" dir="ltr">{{ \App\Support\MoneyFormatter::egp($item->price) }}</bdi>
                        </article>
                    @endforeach
                </div>
                <p class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4 text-lg font-extrabold text-slate-950">
                    <span>{{ __('storefront.account.current_total') }}</span>
                    <bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($order->grand_total) }}</bdi>
                </p>
            </section>
        </div>

        <aside class="grid content-start gap-3">
            <a class="button button-quiet w-full" href="{{ route('user.orders.tracking', $order->id) }}">{{ __('storefront.account.tracking') }}</a>
            @if($canCancel)
                <form method="POST" action="{{ route('user.orders.cancel', $order->id) }}" class="rounded-2xl border border-red-100 bg-white p-5 shadow-sm">
                    @csrf
                    <label for="cancel_reason" class="field-label">{{ __('storefront.account.cancel_reason_optional') }}</label>
                    <input id="cancel_reason" class="form-control" name="reason" type="text" maxlength="500" value="{{ old('reason') }}" placeholder="{{ __('storefront.account.cancel_placeholder') }}" @if($errors->has('reason')) aria-invalid="true" aria-describedby="cancel-reason-error" @endif>
                    <x-input-error id="cancel-reason-error" :messages="$errors->get('reason')" class="mt-1" />
                    <button class="button button-danger mt-4 w-full" type="submit">{{ __('orders.actions.cancel') }}</button>
                </form>
            @else
                <p class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">{{ __('storefront.account.cancel_unavailable') }}</p>
            @endif
        </aside>
    </div>
@endsection
