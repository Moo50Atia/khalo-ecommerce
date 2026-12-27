@extends('layouts.app')

@section('title', __('checkout.title'))

@section('content')
    <header class="mb-7 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-bold text-emerald-800">{{ __('storefront.cart.title') }}</p>
            <h1 class="mt-1 text-3xl font-extrabold text-slate-950">{{ __('checkout.title') }}</h1>
            <p class="mt-2 text-slate-600">{{ __('checkout.intro') }}</p>
        </div>
        <a class="button button-quiet" href="{{ route('user.cart') }}">{{ __('checkout.back_to_cart') }}</a>
    </header>

    <div class="app-alert app-alert-warning mb-5" role="note">
        <div>
            <h2 class="font-bold">{{ __('checkout.payment_heading') }}</h2>
            <p class="mt-1">{{ __('checkout.payment_deferred_notice') }}</p>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_19rem]">
        <form method="POST" action="{{ route('user.checkout.store', $cart->id) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @csrf
            <input type="hidden" name="same_as_shipping" value="1">
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

            <fieldset>
                <legend class="mb-5 text-xl font-extrabold text-slate-950">{{ __('checkout.delivery_heading') }}</legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    @php($fields = [
                        ['name', __('checkout.fields.customer_name'), 'text', true, 'name'],
                        ['email', __('checkout.fields.email'), 'email', true, 'email'],
                        ['phone', __('checkout.fields.phone'), 'tel', true, 'tel'],
                        ['governorate', __('checkout.fields.governorate'), 'text', true, 'address-level1'],
                        ['city', __('checkout.fields.city'), 'text', true, 'address-level2'],
                        ['street', __('checkout.fields.street'), 'text', true, 'street-address'],
                        ['building_number', __('checkout.fields.building_number'), 'text', true, 'address-line1'],
                        ['floor', __('checkout.fields.floor'), 'text', false, 'off'],
                        ['apartment', __('checkout.fields.apartment'), 'text', false, 'off'],
                    ])

                    @foreach($fields as [$field, $label, $type, $required, $autocomplete])
                        <div @class(['sm:col-span-2' => $field === 'street'])>
                            <label for="{{ $field }}" class="field-label">{{ $label }} @if($required)<span class="text-red-700" aria-hidden="true">*</span><span class="sr-only">{{ __('storefront.form.required') }}</span>@else <span class="font-normal text-slate-500">({{ __('storefront.form.optional') }})</span>@endif</label>
                            <input id="{{ $field }}" class="form-control" name="{{ $field }}" type="{{ $type }}" value="{{ old($field, match($field) { 'name' => auth()->user()->name, 'email' => auth()->user()->email, 'phone' => auth()->user()->phone, default => '' }) }}" @required($required) maxlength="{{ match($field) { 'building_number' => 50, 'floor', 'apartment' => 30, default => 255 } }}" autocomplete="{{ $autocomplete }}" @if(in_array($type, ['email', 'tel'], true)) inputmode="{{ $type === 'email' ? 'email' : 'tel' }}" dir="ltr" @endif @if($errors->has($field)) aria-invalid="true" aria-describedby="{{ $field }}-error" @endif>
                            <x-input-error id="{{ $field }}-error" :messages="$errors->get($field)" class="mt-1" />
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <div class="mt-5 grid gap-4">
                <div>
                    <label for="instructions" class="field-label">{{ __('checkout.fields.address_instructions') }} <span class="font-normal text-slate-500">({{ __('storefront.form.optional') }})</span></label>
                    <input id="instructions" class="form-control" name="instructions" type="text" value="{{ old('instructions') }}" maxlength="500" autocomplete="off" @if($errors->has('instructions')) aria-invalid="true" aria-describedby="instructions-error" @endif>
                    <x-input-error id="instructions-error" :messages="$errors->get('instructions')" class="mt-1" />
                </div>
                <div>
                    <label for="coupon_code" class="field-label">{{ __('checkout.fields.coupon_code') }} <span class="font-normal text-slate-500">({{ __('storefront.form.optional') }})</span></label>
                    <input id="coupon_code" class="form-control font-mono" name="requested_coupon_code" type="text" value="{{ old('requested_coupon_code', $cart->coupon?->code) }}" maxlength="100" dir="ltr" autocomplete="off" @if($errors->has('coupon_code') || $errors->has('requested_coupon_code')) aria-invalid="true" aria-describedby="checkout-coupon-error" @endif>
                    <p class="field-help mt-2">{{ __('checkout.coupon_help') }}</p>
                    <x-input-error id="checkout-coupon-error" :messages="$errors->get('coupon_code')" class="mt-1" />
                    <x-input-error :messages="$errors->get('requested_coupon_code')" class="mt-1" />
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="submit" name="coupon_action" value="apply" formaction="{{ route('user.checkout.coupon', $cart->id) }}" formnovalidate class="button button-quiet">{{ __('checkout.apply_coupon') }}</button>
                        @if($cart->coupon)
                            <button type="submit" name="coupon_action" value="remove" formaction="{{ route('user.checkout.coupon', $cart->id) }}" formnovalidate class="button button-quiet">{{ __('checkout.remove_coupon') }}</button>
                        @endif
                    </div>
                </div>
                <div>
                    <label for="notes" class="field-label">{{ __('checkout.fields.customer_notes') }} <span class="font-normal text-slate-500">({{ __('storefront.form.optional') }})</span></label>
                    <textarea id="notes" class="form-control min-h-24" name="notes" rows="3" maxlength="1000" @if($errors->has('notes')) aria-invalid="true" aria-describedby="checkout-notes-error" @endif>{{ old('notes') }}</textarea>
                    <x-input-error id="checkout-notes-error" :messages="$errors->get('notes')" class="mt-1" />
                </div>
            </div>

            <div class="mt-6 border-t border-slate-100 pt-5">
                <p class="mb-4 flex items-center justify-between gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-base font-extrabold text-emerald-950" data-testid="checkout-submit-total">
                    <span>{{ __('checkout.total', ['count' => $NumOfProduct]) }}</span>
                    <bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($total) }}</bdi>
                </p>
                <button class="button button-primary w-full sm:w-auto" type="submit">{{ __('checkout.submit') }}</button>
            </div>
        </form>

        <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="order-summary-heading">
            <h2 id="order-summary-heading" class="text-xl font-extrabold text-slate-950">{{ __('checkout.summary') }}</h2>
            <div class="mt-4 grid gap-3">
                @foreach($cart->items as $item)
                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-900">{{ $item->product?->name ?? __('storefront.account.archived_product') }}</p>
                            @if($item->variant)<p class="mt-1 text-xs text-slate-600">{{ $item->variant->option_name }}: {{ $item->variant->option_value }}</p>@endif
                            <p class="mt-1 text-xs text-slate-600">{{ __('storefront.account.quantity') }}: <bdi dir="ltr">{{ $item->quantity }}</bdi></p>
                        </div>
                        <bdi class="shrink-0 font-bold text-slate-950" dir="ltr">{{ \App\Support\MoneyFormatter::egp(($item->unit_price_piastres * $item->quantity) / 100) }}</bdi>
                    </div>
                @endforeach
            </div>
            <p class="mt-4 flex items-center justify-between gap-3 text-lg font-extrabold text-slate-950">
                <span>{{ __('checkout.subtotal') }}</span>
                <bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($subtotal) }}</bdi>
            </p>
            @if($discount > 0)
                <p class="mt-2 flex items-center justify-between gap-3 text-sm font-semibold text-emerald-800">
                    <span>{{ __('checkout.discount') }} @if($cart->coupon)<bdi dir="ltr">({{ $cart->coupon->code }})</bdi>@endif</span>
                    <bdi dir="ltr">−{{ \App\Support\MoneyFormatter::egp($discount) }}</bdi>
                </p>
            @endif
            <p class="mt-3 flex items-center justify-between gap-3 border-t border-slate-100 pt-3 text-lg font-extrabold text-slate-950">
                <span>{{ __('checkout.total', ['count' => $NumOfProduct]) }}</span>
                <bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($total) }}</bdi>
            </p>
        </aside>
    </div>
@endsection
