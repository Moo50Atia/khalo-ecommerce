<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سلة التسوق — خالو</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900 min-h-screen p-4 md:p-8">
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold">سلة التسوق</h1>
            <a href="{{ route('products.index') }}" class="text-sm text-indigo-600 hover:underline">متابعة التسوق</a>
        </div>

        @if(session('done') || session('success'))
            <div class="p-3 rounded bg-green-50 text-green-800 border border-green-200">{{ session('done') ?? session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="p-3 rounded bg-red-50 text-red-800 border border-red-200">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="p-3 rounded bg-red-50 text-red-800 border border-red-200">
                <ul class="list-disc list-inside text-sm">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(!empty($priceChanges))
            <div class="p-4 rounded-lg bg-amber-50 border border-amber-300 text-amber-900 text-sm space-y-1">
                <p class="font-semibold">تنبيه: تغيرت أسعار بعض المنتجات منذ إضافتها إلى السلة:</p>
                <ul class="list-disc list-inside">
                    @foreach($priceChanges as $change)
                        <li>{{ $change['product'] }}: من {{ number_format($change['old'], 2) }} ج.م إلى {{ number_format($change['new'], 2) }} ج.م</li>
                    @endforeach
                </ul>
                <p>اضغط على «تحديث السلة والمتابعة للدفع» لاعتماد السعر الحالي.</p>
            </div>
        @endif

        @if(!$cart || $cart->items->isEmpty())
            <div class="bg-white rounded-xl shadow p-10 text-center space-y-4">
                <p class="text-gray-600 text-lg">سلة التسوق فارغة حالياً.</p>
                <a href="{{ route('products.index') }}" class="inline-block bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold hover:bg-indigo-700">
                    تصفح المنتجات
                </a>
            </div>
        @else
            <form method="POST" action="{{ route('user.cart.update', $cart->id) }}" class="bg-white rounded-xl shadow overflow-hidden">
                @csrf
                @method('PUT')
                <div class="divide-y">
                    @foreach($cart->items as $item)
                        <div class="p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div>
                                <div class="font-semibold">{{ $item->product?->name ?? 'منتج غير متاح' }}</div>
                                <div class="text-sm text-gray-500">
                                    {{ $item->variant?->option_name }}: {{ $item->variant?->option_value }}
                                    @if($item->variant?->sku)
                                        <span class="font-mono text-xs mr-2" dir="ltr">({{ $item->variant->sku }})</span>
                                    @endif
                                </div>
                                <div class="text-sm text-gray-700 mt-1">
                                    {{ number_format($item->unit_price_piastres / 100, 2) }} ج.م
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <input type="number" name="items[{{ $item->id }}][quantity]"
                                       value="{{ $item->quantity }}" min="1" max="{{ max(1, (int) ($item->variant?->stock ?? 1)) }}"
                                       class="w-20 border rounded-lg px-2 py-1 text-center">
                                <span class="font-semibold whitespace-nowrap">
                                    {{ number_format(($item->unit_price_piastres * $item->quantity) / 100, 2) }} ج.م
                                </span>
                                <a href="#" onclick="event.preventDefault(); document.getElementById('remove-item-{{ $item->id }}').submit();"
                                   class="text-sm text-red-600 hover:underline">حذف</a>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="p-4 bg-gray-50 flex flex-col md:flex-row items-center justify-between gap-4 border-t">
                    <div class="text-lg font-bold">
                        الإجمالي الفرعي: {{ number_format($total, 2) }} ج.م
                    </div>
                    <button type="submit" class="w-full md:w-auto bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold hover:bg-indigo-700">
                        تحديث السلة والمتابعة للدفع
                    </button>
                </div>
            </form>

            @foreach($cart->items as $item)
                <form id="remove-item-{{ $item->id }}" method="POST" action="{{ route('user.cart.item.delete', $item->id) }}" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
            @endforeach

            <div class="bg-white rounded-xl shadow p-4">
                @if($cart->coupon)
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-green-700">الكوبون المطبق: <strong class="font-mono" dir="ltr">{{ $cart->coupon->code }}</strong></span>
                        <form method="POST" action="{{ route('user.cart.coupon.remove') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm text-red-600 hover:underline">إزالة الكوبون</button>
                        </form>
                    </div>
                @else
                    <form method="POST" action="{{ route('user.cart.coupon.apply') }}" class="flex gap-2">
                        @csrf
                        <input name="coupon_code" type="text" placeholder="أدخل كود الخصم" dir="ltr"
                               class="flex-1 border rounded-lg px-3 py-2 font-mono">
                        <button type="submit" class="bg-gray-800 text-white rounded-lg px-5 py-2 text-sm hover:bg-gray-900">
                            تطبيق
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>
</body>
</html>
