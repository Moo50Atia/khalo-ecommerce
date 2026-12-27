@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">سلة التسوق</h1>
                <p class="mt-1 text-sm text-gray-600">تُحفظ هذه السلة على هذا المتصفح حتى تسجيل الدخول.</p>
            </div>
            <a href="{{ route('products.index') }}" class="button button-quiet">متابعة التسوق</a>
        </header>

        @if($items === [])
            <section class="rounded-2xl bg-white p-8 text-center shadow-sm">
                <p class="text-lg text-gray-700">سلتك فارغة حالياً.</p>
                <a href="{{ route('products.index') }}" class="button button-primary mt-4 inline-flex">تصفح المنتجات</a>
            </section>
        @else
            <section class="divide-y rounded-2xl bg-white shadow-sm">
                @foreach($items as $item)
                    <article class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center">
                        @php($imageUrl = $item['product']?->image?->url ? asset('storage/'.$item['product']->image->url) : null)
                        <x-image-fallback :src="$imageUrl" :alt="$item['product']?->name ?? 'منتج غير متاح'" kind="product" class="h-24 w-24 shrink-0 rounded-lg object-cover" />
                        <div class="min-w-0 flex-1">
                            <h2 class="font-bold">{{ $item['product']?->name ?? 'منتج غير متاح' }}</h2>
                            @if($item['variant'])
                                <p class="mt-1 text-sm text-gray-600">{{ $item['variant']->option_name }}: {{ $item['variant']->option_value }}</p>
                            @endif
                            @if($item['valid'])
                                <p class="mt-1 text-sm"><bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($item['unit_price']) }}</bdi> للقطعة</p>
                                <p class="mt-1 font-semibold"><bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($item['line_total']) }}</bdi></p>
                            @else
                                <p role="status" class="mt-2 text-sm font-semibold text-red-700">هذا الخيار لم يعد متاحاً. احذفه من السلة للمتابعة.</p>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-end gap-2">
                            @if($item['valid'] && $item['stock'] > 0)
                                <form method="POST" action="{{ route('guest.cart.items.update', $item['variant_id']) }}" class="flex items-end gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <label class="grid gap-1 text-xs">الكمية
                                        <input type="number" name="quantity" value="{{ $item['quantity'] }}" min="1" max="{{ min(99, $item['stock']) }}" required class="form-control w-20">
                                    </label>
                                    <button class="button button-quiet">تحديث</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('guest.cart.items.destroy', $item['variant_id']) }}">
                                @csrf
                                @method('DELETE')
                                <button class="button button-danger">حذف</button>
                            </form>
                        </div>
                    </article>
                @endforeach
                <div class="flex flex-wrap items-center justify-between gap-4 border-t bg-gray-50 p-5">
                    <p class="text-lg font-bold">الإجمالي المبدئي: <bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($total) }}</bdi></p>
                    <a href="{{ route('guest.cart.checkout') }}" class="button button-primary">المتابعة لإتمام الطلب</a>
                </div>
            </section>
        @endif
    </div>
@endsection

@section('script')
    <script>
        window.addEventListener('pageshow', (event) => {
            if (event.persisted) window.location.reload();
        });
    </script>
@endsection
