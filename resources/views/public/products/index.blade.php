@extends('layouts.app')

@section('content')
    <h1 class="text-3xl font-bold">Products</h1>
    <form action="{{ route('product.search') }}" class="my-6 flex flex-wrap gap-3 items-end">
        <label>Search products
            <input class="block rounded" name="search" maxlength="255" value="{{ request('search') }}">
        </label>
        <label>Maximum price
            <input class="block rounded" type="number" min="0" step="0.01" name="max_price" value="{{ request('max_price') }}">
        </label>
        <button class="rounded bg-gray-900 px-5 py-2 text-white">Search</button>
    </form>
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($products as $product)
            <a class="rounded bg-white p-5 shadow-sm hover:shadow" href="{{ route('products.show', $product) }}">
                @if($product->image)
                    <img class="h-48 w-full object-contain" src="{{ asset('storage/'.$product->image->url) }}" alt="">
                @endif
                <h2 class="mt-2 text-xl font-semibold">{{ $product->name }}</h2>
                <p class="my-2">{{ $product->short_description }}</p>
                <strong>{{ number_format($product->price, 2) }}</strong>
            </a>
        @empty
            <p>No products found.</p>
        @endforelse
    </div>
    <div class="my-6">{{ $products->withQueryString()->links() }}</div>
@endsection
