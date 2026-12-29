@extends('layouts.app')

@section('title', __('admin.titles.blog_details'))
@section('content')
    <article class="space-y-5 rounded bg-white p-6">
        <x-image-fallback :src="$blog->image?->url" :alt="$blog->title" class="h-64 w-full rounded-xl" />
        <h1 class="text-2xl font-semibold">{{ $blog->title }}</h1>
        <p>{{ $blog->short_description }}</p>
        <p class="whitespace-pre-line">{{ $blog->content }}</p>
        <a class="block underline" href="{{ route('admin.blogs.edit', $blog) }}">تعديل المقال</a>
        <form method="POST" action="{{ route('admin.blogs.destroy', $blog) }}" onsubmit="return confirm('هل تريد حذف هذا المقال؟')">
            @csrf
            @method('DELETE')
            <button class="text-red-700 underline" type="submit">حذف المقال</button>
        </form>
    </article>
@endsection
