@extends('layouts.app')

@section('title', __('admin.titles.category_details'))

@section('content')
    <div class="mx-auto max-w-2xl space-y-5 rounded bg-white p-6 shadow-sm">
        <a class="underline" href="{{ route('admin.categories.index') }}">كل التصنيفات</a>
        <h1 class="text-2xl font-bold">{{ $category->name }}</h1>
        <p>{{ $category->description }}</p>
        <p>{{ $category->is_active ? 'نشط' : 'غير نشط' }}</p>
        <a class="block underline" href="{{ route('admin.categories.edit', $category) }}">تعديل التصنيف</a>
    </div>
@endsection
