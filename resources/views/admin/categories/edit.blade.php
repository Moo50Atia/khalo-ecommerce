@extends('layouts.app')

@section('title', __('admin.titles.category_edit'))

@section('content')
    <div class="mx-auto max-w-2xl space-y-5 rounded bg-white p-6 shadow-sm">
        <a class="underline" href="{{ route('admin.categories.index') }}">كل التصنيفات</a>
        <h1 class="text-2xl font-bold">تعديل التصنيف</h1>
        @include('admin.categories.form')
    </div>
@endsection
