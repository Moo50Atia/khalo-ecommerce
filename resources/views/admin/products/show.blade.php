@extends('layouts.app')

@section('title', __('admin.titles.product_details'))
@section('content')
    <main class="mx-auto max-w-5xl space-y-6">
        <article class="space-y-5 rounded bg-white p-6 shadow">
            <x-image-fallback :src="$product->image?->url" :alt="$product->name" class="h-64 w-full rounded-xl" />
            <h1 class="text-2xl font-semibold">{{ $product->name }}</h1>
            <p class="font-semibold"><bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($product->price) }}</bdi></p>
            <p>{{ $product->short_description }}</p>
            <p class="whitespace-pre-line">{{ $product->description }}</p>
            <div class="flex flex-wrap gap-3">
                <a class="underline" href="{{ route('admin.products.edit', $product) }}">تعديل المنتج</a>
                @if($product->is_active)
                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('هل تريد أرشفة المنتج؟')">
                        @csrf @method('DELETE')
                        <button type="submit" class="rounded border px-4 py-2">أرشفة المنتج</button>
                    </form>
                @endif
            </div>
        </article>

        @if(session('success'))
            <p role="status" class="rounded border border-green-200 bg-green-50 p-3 text-green-800">{{ session('success') }}</p>
        @endif
        @if($errors->any())
            <div role="alert" class="rounded border border-red-200 bg-red-50 p-3 text-red-800">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <section class="space-y-4 rounded bg-white p-6 shadow">
            <h2 class="text-xl font-semibold">المتغيرات والمخزون</h2>
            @forelse($product->variants as $variant)
                <article class="grid gap-4 rounded border p-4 lg:grid-cols-2">
                    <form method="POST" action="{{ route('admin.products.variants.update', [$product, $variant]) }}" class="grid gap-3">
                        @csrf @method('PUT')
                        <h3 class="font-semibold">تعديل {{ $variant->option_name }}: {{ $variant->option_value }}</h3>
                        <label>اسم الخيار <input class="block w-full rounded border p-2" name="option_name" value="{{ $variant->option_name }}" required></label>
                        <label>القيمة <input class="block w-full rounded border p-2" name="option_value" value="{{ $variant->option_value }}" required></label>
                        <label>SKU <input class="block w-full rounded border p-2" name="sku" value="{{ $variant->sku }}" dir="ltr"></label>
                        <label>تعديل السعر <input class="block w-full rounded border p-2" type="number" step="0.01" min="{{ max(-99999999.99, -$product->price) }}" max="{{ min(99999999.99, 9999999999.99 - $product->price) }}" name="price_modifier" value="{{ $variant->price_modifier }}"></label>
                        <p class="rounded bg-gray-50 p-2">الرصيد الحالي: {{ $variant->stock }}. استخدم نموذج تعديل المخزون لتغيير الرصيد.</p>
                        <label><input type="checkbox" name="is_available" value="1" @checked($variant->is_available)> متاح للبيع</label>
                        <button type="submit" class="rounded bg-indigo-700 px-4 py-2 text-white">حفظ المتغير</button>
                    </form>
                    <form method="POST" action="{{ route('admin.products.variants.stock', [$product, $variant]) }}" class="grid content-start gap-3 border-t pt-4 lg:border-l lg:border-t-0 lg:pl-4 lg:pt-0">
                        @csrf @method('PATCH')
                        <h3 class="font-semibold">تعديل المخزون الحالي: {{ $variant->stock }}</h3>
                        <label>الكمية المضافة أو المخصومة
                            <input class="block w-full rounded border p-2" type="number" name="delta" min="{{ -$variant->stock }}" max="{{ 2147483647 - $variant->stock }}" required placeholder="مثال: 5 أو -2">
                        </label>
                        <label>سبب التعديل
                            <input class="block w-full rounded border p-2" name="reason" required minlength="3" maxlength="255" placeholder="مثال: استلام شحنة">
                        </label>
                        <button type="submit" class="rounded bg-green-700 px-4 py-2 text-white">تسجيل تعديل المخزون</button>
                    </form>
                </article>
            @empty
                <p class="text-gray-600">لا توجد متغيرات لهذا المنتج.</p>
            @endforelse

            <form method="POST" action="{{ route('admin.products.variants.store', $product) }}" class="grid gap-3 rounded border border-dashed p-4 md:grid-cols-2">
                @csrf
                <h3 class="font-semibold md:col-span-2">إضافة متغير</h3>
                <label>اسم الخيار <input class="block w-full rounded border p-2" name="option_name" required></label>
                <label>القيمة <input class="block w-full rounded border p-2" name="option_value" required></label>
                <label>SKU <input class="block w-full rounded border p-2" name="sku"></label>
                <label>تعديل السعر <input class="block w-full rounded border p-2" type="number" step="0.01" min="{{ max(-99999999.99, -$product->price) }}" max="{{ min(99999999.99, 9999999999.99 - $product->price) }}" name="price_modifier" value="0"></label>
                <label>الرصيد الابتدائي <input class="block w-full rounded border p-2" type="number" min="0" max="2147483647" name="stock" value="0" required></label>
                <label>سبب الرصيد الابتدائي <input class="block w-full rounded border p-2" name="reason" minlength="3" maxlength="255" required placeholder="مثال: رصيد افتتاحي من المورد"></label>
                <label><input type="checkbox" name="is_available" value="1" checked> متاح للبيع</label>
                <button type="submit" class="rounded bg-indigo-700 px-4 py-2 text-white md:col-span-2">إضافة المتغير</button>
            </form>
        </section>
    </main>
@endsection
