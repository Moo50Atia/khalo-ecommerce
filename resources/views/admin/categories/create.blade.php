@extends('layouts.app')

@section('title', __('admin.titles.category_create'))

@section('content')
    <div class="mx-auto max-w-2xl space-y-5 rounded bg-white p-6 shadow-sm">
        <a class="underline" href="{{ route('admin.categories.index') }}">كل التصنيفات</a>
        <h1 class="text-2xl font-bold">إضافة تصنيف</h1>
        @include('admin.categories.form')
    </div>
@endsection
