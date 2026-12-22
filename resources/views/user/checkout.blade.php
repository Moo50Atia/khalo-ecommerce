<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إتمام الطلب — خالو</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900 min-h-screen p-4 md:p-8">
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold">إتمام الطلب</h1>
            <a href="{{ route('user.cart') }}" class="text-sm text-indigo-600 hover:underline">العودة إلى السلة</a>
        </div>

        @if($errors->any())
            <div class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="p-4 rounded-lg bg-amber-50 border border-amber-300 text-amber-900 text-sm">
            <strong>ملاحظة الدفع:</strong> وسائل الدفع الإلكتروني قيد المراجعة حالياً من قبل الإدارة. يمكنك إرسال طلبك الآن بدون اختيار وسيلة دفع، وسيبقى الطلب <strong>في انتظار الموافقة</strong> وبحالة <strong>غير مدفوع</strong> حتى تتواصل معك الإدارة.
        </div>

        <form method="POST" action="{{ route('user.checkout.store', $cart->id) }}" class="bg-white rounded-xl shadow p-6 space-y-5">
            @csrf
            <input type="hidden" name="same_as_shipping" value="1">
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="name" class="block text-sm font-medium mb-1">الاسم الكامل *</label>
                    <input id="name" name="name" type="text" required value="{{ old('name', auth()->user()->name) }}"
                           class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium mb-1">البريد الإلكتروني *</label>
                    <input id="email" name="email" type="email" required value="{{ old('email', auth()->user()->email) }}" dir="ltr"
                           class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label for="phone" class="block text-sm font-medium mb-1">رقم الهاتف المصري *</label>
                    <input id="phone" name="phone" type="tel" required value="{{ old('phone', auth()->user()->phone) }}"
                           placeholder="01012345678" dir="ltr" class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label for="governorate" class="block text-sm font-medium mb-1">المحافظة *</label>
                    <input id="governorate" name="governorate" type="text" required value="{{ old('governorate') }}"
                           placeholder="القاهرة، الجيزة، الإسكندرية..." class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label for="city" class="block text-sm font-medium mb-1">المدينة / الحي *</label>
                    <input id="city" name="city" type="text" required value="{{ old('city') }}" class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label for="street" class="block text-sm font-medium mb-1">اسم الشارع *</label>
                    <input id="street" name="street" type="text" required value="{{ old('street') }}" class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label for="building_number" class="block text-sm font-medium mb-1">رقم العمارة / المبنى *</label>
                    <input id="building_number" name="building_number" type="text" required value="{{ old('building_number') }}"
                           class="w-full border rounded-lg px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="floor" class="block text-sm font-medium mb-1">الدور</label>
                        <input id="floor" name="floor" type="text" value="{{ old('floor') }}" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label for="apartment" class="block text-sm font-medium mb-1">الشقة</label>
                        <input id="apartment" name="apartment" type="text" value="{{ old('apartment') }}" class="w-full border rounded-lg px-3 py-2">
                    </div>
                </div>
            </div>

            <div>
                <label for="instructions" class="block text-sm font-medium mb-1">تعليمات التوصيل (اختياري)</label>
                <input id="instructions" name="instructions" type="text" value="{{ old('instructions') }}"
                       class="w-full border rounded-lg px-3 py-2">
            </div>

            <div>
                <label for="coupon_code" class="block text-sm font-medium mb-1">كود الخصم (اختياري)</label>
                <input id="coupon_code" name="coupon_code" type="text" dir="ltr"
                       value="{{ old('coupon_code', $cart->coupon?->code) }}" class="w-full border rounded-lg px-3 py-2 font-mono">
            </div>

            <div>
                <label for="notes" class="block text-sm font-medium mb-1">ملاحظات الطلب (اختياري)</label>
                <textarea id="notes" name="notes" rows="2" class="w-full border rounded-lg px-3 py-2">{{ old('notes') }}</textarea>
            </div>

            <div class="border-t pt-4 flex items-center justify-between">
                <div class="text-lg font-bold">
                    الإجمالي ({{ $NumOfProduct }} قطعة): {{ number_format($total, 2) }} ج.م
                </div>
                <button type="submit" class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold hover:bg-indigo-700">
                    تأكيد وإرسال الطلب
                </button>
            </div>
        </form>
    </div>
</body>
</html>
