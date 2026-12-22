@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-2xl space-y-5 rounded bg-white p-6 shadow-sm">
        <a class="underline" href="{{ route('admin.categories.index') }}">All categories</a>
        <h1 class="text-2xl font-bold">Create category</h1>
        @include('admin.categories.form')
    </div>
@endsection
