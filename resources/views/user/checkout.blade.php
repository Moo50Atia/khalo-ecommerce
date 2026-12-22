@extends('layouts.app')

@section('content')
<main class="mx-auto max-w-3xl px-4 py-10">
    <h1 class="mb-2 text-3xl font-bold">إتمام الطلب</h1>
    <p class="mb-6 text-gray-600">{{ $NumOfProduct }} قطعة · الإجمالي {{ number_format($order->grand_total ?? $order->items->sum(fn($item) => $item->price * $item->quantity), 2) }} ج.م</p>
    @if($errors->any())<div class="mb-5 rounded bg-red-100 p-3 text-red-800">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('user.checkout.store', $order->id) }}" class="space-y-5 rounded-lg border bg-white p-6">
        @csrf
        <div><label for="name" class="mb-1 block font-medium">الاسم</label><input id="name" name="name" value="{{ old('name', auth()->user()->name) }}" required maxlength="255" class="w-full rounded border p-3"></div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div><label for="email" class="mb-1 block font-medium">البريد الإلكتروني</label><input id="email" type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required maxlength="255" class="w-full rounded border p-3"></div>
            <div><label for="phone" class="mb-1 block font-medium">رقم الهاتف</label><input id="phone" name="phone" value="{{ old('phone', auth()->user()->phone) }}" required maxlength="20" class="w-full rounded border p-3"></div>
        </div>
        <div><label for="shipping_address" class="mb-1 block font-medium">عنوان التوصيل</label><textarea id="shipping_address" name="shipping_address" required maxlength="500" rows="3" class="w-full rounded border p-3">{{ old('shipping_address', $order->shipping_address['address'] ?? '') }}</textarea></div>
        <input type="hidden" name="address" value="{{ old('address') }}">
        <div class="flex items-center gap-2"><input id="same_as_shipping" type="checkbox" name="same_as_shipping" value="1" @checked(old('same_as_shipping', true))><label for="same_as_shipping">عنوان الفاتورة هو نفسه عنوان التوصيل</label></div>
        <div id="billing-address-fields"><label for="billing_address" class="mb-1 block font-medium">عنوان الفاتورة</label><textarea id="billing_address" name="billing_address" maxlength="500" rows="3" class="w-full rounded border p-3">{{ old('billing_address', $order->billing_address['address'] ?? '') }}</textarea></div>
        <div><label for="payment_method" class="mb-1 block font-medium">طريقة الدفع</label><select id="payment_method" name="payment_method" required class="w-full rounded border bg-white p-3"><option value="">اختر طريقة الدفع</option><option value="cod" @selected(old('payment_method') === 'cod')>الدفع عند الاستلام</option><option value="bank_transfer" @selected(old('payment_method') === 'bank_transfer')>تحويل بنكي</option><option value="credit_card" @selected(old('payment_method') === 'credit_card')>بطاقة ائتمان</option></select></div>
        <div><label for="notes" class="mb-1 block font-medium">ملاحظات (اختياري)</label><textarea id="notes" name="notes" maxlength="1000" rows="2" class="w-full rounded border p-3">{{ old('notes') }}</textarea></div>
        <div class="flex justify-between"><a href="{{ route('user.cart') }}" class="rounded border px-5 py-3">العودة للسلة</a><button class="rounded bg-indigo-600 px-5 py-3 font-semibold text-white" type="submit">تأكيد الطلب</button></div>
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
