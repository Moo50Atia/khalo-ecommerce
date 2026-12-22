@extends('layouts.app')

@section('content')
<main dir="rtl" class="mx-auto max-w-3xl px-4 py-10 text-right">
    <h1 class="mb-2 text-3xl font-bold">{{ __('checkout.title') }}</h1>
    <p class="mb-4 text-gray-600">{{ $NumOfProduct }} قطعة · الإجمالي الحالي {{ number_format($order->grand_total ?? $order->items->sum(fn($item) => $item->price * $item->quantity), 2) }} {{ __('storefront.currency') }}</p>

    <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        {{ __('checkout.payment_deferred_notice') }}
    </div>

    @if($errors->any())
        <div class="mb-5 rounded bg-red-100 p-3 text-red-800">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('user.checkout.store', $order->id) }}" class="space-y-5 rounded-lg border bg-white p-6">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">

        <div>
            <label for="name" class="mb-1 block font-medium">{{ __('checkout.fields.customer_name') }}</label>
            <input id="name" name="name" value="{{ old('name', auth()->user()->name) }}" required maxlength="255" class="w-full rounded border p-3">
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="email" class="mb-1 block font-medium">{{ __('checkout.fields.email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required maxlength="255" class="w-full rounded border p-3">
            </div>
            <div>
                <label for="phone" class="mb-1 block font-medium">{{ __('checkout.fields.phone') }}</label>
                <input id="phone" name="phone" value="{{ old('phone', auth()->user()->phone) }}" required maxlength="20" class="w-full rounded border p-3">
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="governorate" class="mb-1 block font-medium">{{ __('checkout.fields.governorate') }}</label>
                <input id="governorate" name="governorate" value="{{ old('governorate') }}" maxlength="100" class="w-full rounded border p-3">
            </div>
            <div>
                <label for="city" class="mb-1 block font-medium">{{ __('checkout.fields.city') }}</label>
                <input id="city" name="city" value="{{ old('city') }}" maxlength="100" class="w-full rounded border p-3">
            </div>
        </div>

        <div>
            <label for="shipping_address" class="mb-1 block font-medium">{{ __('checkout.fields.street') }}</label>
            <textarea id="shipping_address" name="shipping_address" required maxlength="500" rows="3" class="w-full rounded border p-3">{{ old('shipping_address', $order->shipping_address['address'] ?? '') }}</textarea>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="building_number" class="mb-1 block font-medium">{{ __('checkout.fields.building_number') }}</label>
                <input id="building_number" name="building_number" value="{{ old('building_number') }}" maxlength="50" class="w-full rounded border p-3">
            </div>
            <div>
                <label for="floor" class="mb-1 block font-medium">{{ __('checkout.fields.floor') }}</label>
                <input id="floor" name="floor" value="{{ old('floor') }}" maxlength="30" class="w-full rounded border p-3">
            </div>
            <div>
                <label for="apartment" class="mb-1 block font-medium">{{ __('checkout.fields.apartment') }}</label>
                <input id="apartment" name="apartment" value="{{ old('apartment') }}" maxlength="30" class="w-full rounded border p-3">
            </div>
        </div>

        <div>
            <label for="instructions" class="mb-1 block font-medium">{{ __('checkout.fields.address_instructions') }}</label>
            <input id="instructions" name="instructions" value="{{ old('instructions') }}" maxlength="500" class="w-full rounded border p-3">
        </div>

        <div>
            <label for="coupon_code" class="mb-1 block font-medium">كود الخصم (اختياري)</label>
            <input id="coupon_code" name="coupon_code" value="{{ old('coupon_code') }}" maxlength="100" class="w-full rounded border p-3">
        </div>

        <input type="hidden" name="address" value="{{ old('address') }}">
        <div class="flex items-center gap-2">
            <input id="same_as_shipping" type="checkbox" name="same_as_shipping" value="1" @checked(old('same_as_shipping', true))>
            <label for="same_as_shipping">عنوان الفاتورة هو نفسه عنوان التوصيل</label>
        </div>
        <div id="billing-address-fields">
            <label for="billing_address" class="mb-1 block font-medium">عنوان الفاتورة</label>
            <textarea id="billing_address" name="billing_address" maxlength="500" rows="3" class="w-full rounded border p-3">{{ old('billing_address', $order->billing_address['address'] ?? '') }}</textarea>
        </div>

        <div>
            <label for="notes" class="mb-1 block font-medium">{{ __('checkout.fields.customer_notes') }}</label>
            <textarea id="notes" name="notes" maxlength="1000" rows="2" class="w-full rounded border p-3">{{ old('notes') }}</textarea>
        </div>

        <div class="flex justify-between">
            <a href="{{ route('user.cart') }}" class="rounded border px-5 py-3">العودة للسلة</a>
            <button class="rounded bg-indigo-600 px-5 py-3 font-semibold text-white" type="submit">{{ __('orders.actions.submit') }}</button>
        </div>
    </form>
</main>
@endsection

@section('script')
<script>
const same = document.querySelector('#same_as_shipping');
const billingFields = document.querySelector('#billing-address-fields');
const billing = document.querySelector('#billing_address');
function toggleBilling() { billingFields.hidden = same.checked; billing.required = !same.checked; }
same.addEventListener('change', toggleBilling);
toggleBilling();
</script>
@endsection
