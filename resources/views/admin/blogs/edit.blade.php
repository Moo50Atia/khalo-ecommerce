@extends('layouts.app')

@section('title', __('admin.titles.blog_edit'))
@section('content')
    <h1 class="text-2xl font-semibold">تعديل المقال</h1>
    <form class="my-6 grid max-w-xl gap-4" method="post" enctype="multipart/form-data" action="{{ route('admin.blogs.update', $blog) }}">
        @csrf
        @method('put')
        @foreach($errors->all() as $error)<p class="text-red-700">{{ $error }}</p>@endforeach
        <label>العنوان <input class="block w-full rounded" name="title" required value="{{ old('title', $blog->title) }}"></label>
        <label>نبذة مختصرة <textarea class="block w-full rounded" name="short_description">{{ old('short_description', $blog->short_description) }}</textarea></label>
        <label>المحتوى <textarea class="block w-full rounded" rows="10" name="content" required>{{ old('content', $blog->content) }}</textarea></label>
        <label>الكاتب <select name="author_id">
            @foreach($authors as $author)
                <option value="{{ $author->id }}" @selected(old('author_id', $blog->author_id) == $author->id)>{{ $author->name }}</option>
            @endforeach
        </select></label>
        <div class="grid gap-2">
            <label for="blog-cover">صورة الغلاف</label>
            <x-image-fallback :src="$blog->image?->url" :alt="$blog->title" class="h-40 w-40 rounded-xl border" />
            <input id="blog-cover" type="file" name="cover_image" accept="image/png,image/jpeg,image/gif">
        </div>
        <label><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $blog->is_published))> منشور</label>
        <button class="rounded bg-indigo-700 px-5 py-3 text-white">حفظ المقال</button>
    </form>
@endsection
