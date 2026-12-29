@extends('layouts.app')

@section('title', $product->name)

@section('content')
    @php
        $imageUrl = $product->image?->url ? asset('storage/'.$product->image->url) : null;
        $availableVariants = $product->variants->filter(fn ($variant) => $variant->is_available && $variant->stock > 0);
        $firstAvailableVariantId = $availableVariants->first()?->id;
        $canShop = !auth()->check() || auth()->user()->role === 'user';
    @endphp

    <a class="text-sm font-semibold text-emerald-800 underline" href="{{ route('products.index') }}">العودة إلى المنتجات</a>
    <article class="my-6 grid gap-8 rounded-2xl bg-white p-5 shadow-sm md:grid-cols-2 md:p-8">
        <x-image-fallback :src="$imageUrl" :alt="$product->name" kind="product" class="h-72 w-full rounded-xl object-contain md:h-96" />
        <div class="space-y-5">
            <div>
                <h1 class="text-3xl font-bold text-gray-950">{{ $product->name }}</h1>
                @if($product->short_description)
                    <p class="mt-2 text-gray-600">{{ $product->short_description }}</p>
                @endif
            </div>
            <p class="whitespace-pre-line leading-7 text-gray-700">{{ $product->description }}</p>

            @if($canShop)
                @if($availableVariants->isNotEmpty())
                    <form action="{{ auth()->check() ? route('user.cart.store') : route('guest.cart.items.store') }}" method="post" class="space-y-4 rounded-xl border bg-gray-50 p-4">
                        @csrf
                        @if(auth()->check())
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                        @endif
                        <div>
                            <label for="variant_id" class="mb-2 block font-semibold">اختار المقاس أو النوع</label>
                            <select id="variant_id" name="variant_id" required class="form-control">
                                @foreach($product->variants as $variant)
                                    <option value="{{ $variant->id }}" data-stock="{{ $variant->stock }}" data-price="{{ \App\Support\MoneyFormatter::egp($product->price + $variant->price_modifier) }}" @disabled(!$variant->is_available || $variant->stock < 1) @selected($variant->id === $firstAvailableVariantId)>
                                        {{ $variant->option_name }}: {{ $variant->option_value }} — &#x2068;{{ \App\Support\MoneyFormatter::egp($product->price + $variant->price_modifier) }}&#x2069;
                                        @if(!$variant->is_available || $variant->stock < 1)
                                            (غير متاح)
                                        @else
                                            (متبقي {{ $variant->stock }})
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <p class="text-sm font-semibold text-emerald-900">سعر الاختيار: <bdi id="selected-variant-price" dir="ltr" aria-live="polite"></bdi></p>
                        <div class="flex flex-wrap items-end gap-3">
                            <label class="grid gap-1 text-sm">الكمية
                                <input type="number" name="quantity" value="1" min="1" max="99" required class="form-control w-24" inputmode="numeric">
                            </label>
                            <button type="submit" class="button button-primary">
                                أضف إلى السلة
                            </button>
                            <span class="text-sm text-gray-600">تُراجع الكمية والسعر عند الإضافة.</span>
                        </div>
                    </form>
                @else
                    <p role="status" class="rounded-lg bg-amber-50 p-4 text-amber-900">هذا المنتج غير متوفر حالياً.</p>
                @endif

                @auth
                    @if(auth()->user()->role === 'user')
                        <form method="post" action="{{ route('products.wishlist.add', $product) }}">
                            @csrf
                            <button class="text-sm font-semibold text-indigo-700 underline">أضف إلى المفضلة</button>
                        </form>
                        <form method="post" action="{{ route('products.review.store', $product) }}" class="space-y-2 rounded-xl border p-4">
                            @csrf
                            <h2 class="font-semibold">اكتب تقييماً</h2>
                            <label class="block text-sm">التقييم من 1 إلى 5
                                <input type="number" min="1" max="5" name="rating" required class="mt-1 block w-24 rounded border px-3 py-2">
                            </label>
                            <label class="block text-sm">تعليقك
                                <textarea name="comment" class="mt-1 block w-full rounded border p-3" maxlength="1000" rows="3" aria-label="تعليقك"></textarea>
                            </label>
                            <button class="rounded-lg border px-4 py-2 font-semibold">إرسال التقييم</button>
                        </form>
                    @endif
                @else
                    <p class="text-sm text-gray-600">
                        لإضافة المنتج إلى المفضلة أو كتابة تقييم،
                        <a class="font-semibold text-emerald-800 underline" href="{{ route('login') }}">سجّل الدخول</a>.
                    </p>
                @endauth
            @endif
        </div>
    </article>

    <section aria-labelledby="reviews-heading" class="space-y-3 rounded-xl bg-white p-5 shadow-sm">
        <h2 id="reviews-heading" class="text-xl font-bold">تقييمات العملاء</h2>
        @forelse($product->productReviews->where('is_approved', true) as $review)
            <article class="border-b pb-3 last:border-0">
                <p class="font-semibold">{{ $review->user?->name ?? 'عميل' }} · {{ $review->rating }}/5</p>
                @if($review->comment)<p class="mt-1 text-gray-700">{{ $review->comment }}</p>@endif
            </article>
        @empty
            <p class="text-gray-600">لا توجد تقييمات منشورة بعد.</p>
        @endforelse
    </section>
@endsection

@section('script')
    <script>
        (() => {
            const select = document.getElementById('variant_id');
            const price = document.getElementById('selected-variant-price');
            const quantity = document.querySelector('input[name="quantity"]');
            if (!select || !price || !quantity) return;

            const updateSelection = () => {
                const option = select.selectedOptions[0];
                const stock = Number(option?.dataset.stock || 0);
                quantity.max = String(Math.min(99, stock));
                if (stock > 0 && Number(quantity.value) > stock) quantity.value = String(Math.min(99, stock));
                price.textContent = option?.dataset.price || '';
            };

            select.addEventListener('change', updateSelection);
            updateSelection();
        })();
    </script>
@endsection
