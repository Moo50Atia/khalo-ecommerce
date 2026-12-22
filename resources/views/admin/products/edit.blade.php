@extends('layouts.app')
@section('content')
    <h1 class="text-2xl font-semibold">Edit product</h1>
    <form class="my-6 grid max-w-xl gap-4" method="post" enctype="multipart/form-data" action="{{ route('admin.products.update', $product) }}">
        @csrf
        @method('put')
        @foreach($errors->all() as $error)<p class="text-red-700">{{ $error }}</p>@endforeach
        @foreach(['name' => 'Name', 'short_description' => 'Summary', 'price' => 'Price'] as $field => $label)
            <label>{{ $label }} <input class="block w-full rounded" name="{{ $field }}" value="{{ old($field, $product->$field) }}" required></label>
        @endforeach
        <label>Description <textarea class="block w-full rounded" name="description" required>{{ old('description', $product->description) }}</textarea></label>
        <label>Category <select name="category_id" required>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select></label>
        <label>Store <select name="vendor_id">
            <option value="">Brand</option>
            @foreach($vendors as $vendor)
                <option value="{{ $vendor->id }}" @selected(old('vendor_id', $product->vendor_id) == $vendor->id)>{{ $vendor->store_name }}</option>
            @endforeach
        </select></label>
        <label>Image <input type="file" name="image" accept="image/png,image/jpeg,image/gif"></label>
        <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> Active</label>
        <button class="rounded bg-indigo-700 px-5 py-3 text-white">Save product</button>
    </form>
@endsection
