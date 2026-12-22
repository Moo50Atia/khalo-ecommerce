@extends('layouts.app')
@section('content')
    <article class="space-y-5 rounded bg-white p-6">
        <h1 class="text-2xl font-semibold">{{ $blog->title }}</h1>
        <p>{{ $blog->short_description }}</p>
        <p class="whitespace-pre-line">{{ $blog->content }}</p>
        <a class="block underline" href="{{ route('admin.blogs.edit', $blog) }}">Edit blog</a>
    </article>
@endsection
