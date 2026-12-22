@extends('layouts.app')
@section('content')
    <article class="space-y-5 rounded bg-white p-6">
        <h1 class="text-2xl font-semibold">{{ $product->name }}</h1>
        <p>{{ $product->short_description }}</p>
        <p class="whitespace-pre-line">{{ $product->description }}</p>
        <a class="block underline" href="{{ route('admin.products.edit', $product) }}">Edit product</a>
    </article>
@endsection
