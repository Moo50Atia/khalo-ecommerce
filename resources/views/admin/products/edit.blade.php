@extends('layouts.app')

@section('title', __('admin.titles.product_edit'))
@section('content')
    <h1 class="text-2xl font-semibold">تعديل المنتج</h1>
    <form class="my-6 grid max-w-xl gap-4" method="post" enctype="multipart/form-data" action="{{ route('admin.products.update', $product) }}">
        @csrf
        @method('put')
        @foreach($errors->all() as $error)<p class="text-red-700">{{ $error }}</p>@endforeach
        @foreach(['name' => 'اسم المنتج', 'short_description' => 'نبذة مختصرة', 'price' => 'السعر'] as $field => $label)
            <label>{{ $label }} <input class="block w-full rounded" name="{{ $field }}" value="{{ old($field, $product->$field) }}" required></label>
        @endforeach
        <label>الوصف <textarea class="block w-full rounded" name="description" required>{{ old('description', $product->description) }}</textarea></label>
        <label>التصنيف <select name="category_id" required>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select></label>
        <div class="grid gap-2">
            <label for="product-image">صورة المنتج</label>
            <x-image-fallback :src="$product->image?->url" :alt="$product->name" class="h-40 w-40 rounded-xl border" />
            <input id="product-image" type="file" name="image" accept="image/png,image/jpeg,image/gif">
        </div>
        <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> متاح</label>
        <button class="rounded bg-indigo-700 px-5 py-3 text-white">حفظ المنتج</button>
    </form>
@endsection
