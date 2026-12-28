@extends('layouts.app')

@section('title', __('storefront.cart.title'))

@section('content')
    <header class="mb-7 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-bold text-emerald-800">{{ __('storefront.nav.account') }}</p>
            <h1 class="mt-1 text-3xl font-extrabold text-slate-950">{{ __('storefront.cart.title') }}</h1>
            <p class="mt-2 text-slate-600">{{ __('storefront.cart.intro') }}</p>
        </div>
        <a class="button button-quiet" href="{{ route('products.index') }}">{{ __('storefront.cart.continue_shopping') }}</a>
    </header>

    @if(!empty(session('guest_cart.items', [])))
        <div class="app-alert app-alert-warning mb-5" role="alert">
            <div>
                <p>{{ __('storefront.cart.pending_guest_notice') }}</p>
                <a class="button button-quiet mt-3" href="{{ route('guest.cart.index') }}">{{ __('storefront.cart.review_guest_cart') }}</a>
            </div>
        </div>
    @endif

    @if($errors->has('items'))
        <div class="app-alert app-alert-warning mb-5" role="alert">
            <p>{{ __('storefront.cart.review_quantity_notice') }}</p>
        </div>
    @endif

    @if(!empty($priceChanges))
        <div class="app-alert app-alert-warning mb-5" role="status">
            <div>
                <p class="font-bold">{{ __('storefront.cart.price_changed_notice') }}</p>
                <ul class="mt-2 grid gap-1">
                    @foreach($priceChanges as $change)
                        <li>{{ $change['product'] }}: <bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($change['old']) }}</bdi> ← <bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($change['new']) }}</bdi></li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    @if(!$cart || $cart->items->isEmpty())
        <section class="rounded-3xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center" aria-live="polite">
            <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-emerald-50 text-2xl text-emerald-900" aria-hidden="true">🛍</div>
            <h2 class="mt-4 text-xl font-extrabold text-slate-950">{{ __('storefront.cart.empty_title') }}</h2>
            <p class="mt-2 text-slate-600">{{ __('storefront.cart.empty') }}</p>
            <a class="button button-primary mt-5" href="{{ route('products.index') }}">{{ __('storefront.home.browse_short') }}</a>
        </section>
    @else
        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_19rem]">
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="{{ __('storefront.cart.items_heading') }}">
                <form id="update-cart-form" method="POST" action="{{ route('user.cart.update', $cart->id) }}" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="divide-y divide-slate-100">
                        @foreach($cart->items as $item)
                            <article class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center">
                                <x-image-fallback :src="$item->product?->image?->url" :alt="$item->product?->name ?? __('storefront.account.archived_product')" kind="product" class="h-24 w-full rounded-xl bg-slate-50 object-contain sm:w-24" />
                                <div class="min-w-0 flex-1">
                                    <h2 class="truncate font-bold text-slate-950">{{ $item->product?->name ?? __('storefront.account.archived_product') }}</h2>
                                    @if($item->variant)
                                        <p class="mt-1 text-sm text-slate-600">{{ $item->variant->option_name }}: {{ $item->variant->option_value }}</p>
                                        @if($item->variant->sku)<p class="mt-1 font-mono text-xs text-slate-500" dir="ltr">{{ $item->variant->sku }}</p>@endif
                                    @endif
                                    <p class="mt-2 text-sm font-semibold text-emerald-900"><bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($item->unit_price_piastres / 100) }}</bdi></p>
                                </div>
                                <div class="flex flex-wrap items-end gap-3 sm:justify-end">
                                    <div>
                                        <label class="field-label text-xs" for="quantity-{{ $item->id }}">{{ __('storefront.account.quantity') }}</label>
                                        <input id="quantity-{{ $item->id }}" class="form-control w-24 text-center" type="number" name="items[{{ $item->id }}][quantity]" value="{{ old('items.'.$item->id.'.quantity', $item->quantity) }}" min="1" max="{{ min(99, max(1, (int) ($item->variant?->stock ?? 1))) }}" inputmode="numeric" required @if($errors->has('items.'.$item->id.'.quantity')) aria-invalid="true" aria-describedby="quantity-error-{{ $item->id }}" @endif>
                                        <x-input-error :id="'quantity-error-'.$item->id" :messages="$errors->get('items.'.$item->id.'.quantity')" />
                                    </div>
                                    <p class="pb-2 font-extrabold text-slate-950"><bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp(($item->unit_price_piastres * $item->quantity) / 100) }}</bdi></p>
                                    <button class="button button-quiet text-red-800" type="submit" form="remove-item-{{ $item->id }}">{{ __('storefront.cart.remove') }}</button>
                                </div>
                            </article>
                        @endforeach
                    </div>
                    <div class="border-t border-slate-100 bg-slate-50 p-4 sm:flex sm:items-center sm:justify-between sm:gap-4">
                        <div class="flex flex-wrap gap-2">
                            <button class="button button-primary w-full sm:w-auto" type="submit" name="intent" value="checkout" @disabled($couponError !== null)>{{ __('storefront.cart.proceed_to_checkout') }}</button>
                            <button class="button button-quiet w-full sm:w-auto" type="submit" name="intent" value="update">{{ __('storefront.cart.update_quantities') }}</button>
                        </div>
                    </div>
                </form>
            </section>

            <aside class="grid content-start gap-4">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="coupon-heading">
                    <h2 id="coupon-heading" class="text-lg font-extrabold text-slate-950">{{ __('storefront.cart.coupon_title') }}</h2>
                    @if($cart->coupon)
                        <p class="mt-3 text-sm {{ $couponError ? 'text-slate-700' : 'text-emerald-900' }}">{{ __($couponError ? 'storefront.cart.coupon_saved' : 'storefront.cart.coupon_applied') }}: <bdi dir="ltr" class="font-mono font-bold">{{ $cart->coupon->code }}</bdi></p>
                        @if($couponError)
                            <div class="app-alert app-alert-warning mt-3" role="alert">
                                <div>
                                    <p class="font-bold">{{ __('storefront.cart.invalid_coupon_notice') }}</p>
                                    <p class="mt-1">{{ $couponError }}</p>
                                </div>
                            </div>
                        @endif
                        <form method="POST" action="{{ route('user.cart.coupon.remove') }}" class="mt-4">
                            @csrf
                            @method('DELETE')
                            <button class="button button-quiet w-full" type="submit">{{ __('storefront.cart.remove_coupon') }}</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('user.cart.coupon.apply') }}" class="mt-4 grid gap-3">
                            @csrf
                            <label for="coupon_code" class="field-label">{{ __('storefront.cart.coupon_code') }}</label>
                            <input id="coupon_code" class="form-control font-mono" name="coupon_code" type="text" value="{{ old('coupon_code') }}" maxlength="100" autocomplete="off" dir="ltr" @if($errors->has('coupon_code')) aria-invalid="true" aria-describedby="coupon-code-error" @endif>
                            <x-input-error id="coupon-code-error" :messages="$errors->get('coupon_code')" />
                            <button class="button button-quiet" type="submit">{{ __('storefront.cart.apply_coupon') }}</button>
                        </form>
                    @endif
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="cart-summary-heading" data-testid="cart-summary">
                    <h2 id="cart-summary-heading" class="text-lg font-extrabold text-slate-950">{{ __('checkout.summary') }}</h2>
                    <dl class="mt-4 grid gap-3 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt>{{ __('storefront.cart.subtotal') }}</dt>
                            <dd class="font-semibold"><bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($subtotal) }}</bdi></dd>
                        </div>
                        @if($discount > 0)
                            <div class="flex items-center justify-between gap-3 text-emerald-800">
                                <dt>{{ __('storefront.cart.coupon_discount') }}</dt>
                                <dd class="font-semibold"><bdi dir="ltr">−{{ \App\Support\MoneyFormatter::egp($discount) }}</bdi></dd>
                            </div>
                        @endif
                        <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-3 text-base font-extrabold text-slate-950">
                            <dt>{{ __('storefront.cart.current_total') }}</dt>
                            <dd><bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($total) }}</bdi></dd>
                        </div>
                    </dl>
                </section>

                <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4 text-sm leading-6 text-emerald-950">
                    {{ __('storefront.cart.shipping_pending_notice') }}
                </div>
            </aside>
        </div>

        @foreach($cart->items as $item)
            <form id="remove-item-{{ $item->id }}" method="POST" action="{{ route('user.cart.item.delete', $item->id) }}" class="hidden" aria-hidden="true">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    @endif
@endsection
