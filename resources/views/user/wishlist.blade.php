@extends('layouts.app')

@section('content')
<main class="mx-auto max-w-6xl px-4 py-10">
    <h1 class="mb-6 text-3xl font-bold">قائمة الأمنيات</h1>
    @if($wishlists->isEmpty())
        <div class="rounded-lg border bg-white p-8 text-center text-gray-600">لا توجد منتجات في قائمة الأمنيات بعد.</div>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($wishlists as $wishlist)
                @php($product = $wishlist->product)
                @if($product)
                    <article class="rounded-lg border bg-white p-4">
                        @if($product->image?->url)<img src="{{ asset('storage/'.$product->image->url) }}" alt="{{ $product->name }}" class="mb-4 h-48 w-full rounded object-cover">@endif
                        <h2 class="text-lg font-semibold">{{ $product->name }}</h2>
                        <p class="my-2 text-gray-700">{{ number_format($product->price, 2) }} ج.م</p>
                        <div class="flex items-center justify-between gap-3">
                            <a href="{{ route('products.show', $product->id) }}" class="text-indigo-700 underline">عرض المنتج</a>
                            <form method="POST" action="{{ route('user.wishlist.delete') }}">@csrf @method('DELETE')<input type="hidden" name="product_id" value="{{ $product->id }}"><button class="text-red-700 underline" type="submit">إزالة</button></form>
                        </div>
                    </article>
                @endif
            @endforeach
        </div>
    @endif
</main>
@endsection
