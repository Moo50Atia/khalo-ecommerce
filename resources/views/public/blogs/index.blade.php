@extends('layouts.app')

@section('content')
  <header class="mb-8 flex flex-wrap items-center justify-between gap-4">
    <h1 class="text-3xl font-bold">المدونة</h1>
    @if(in_array(auth()->user()?->role, ['admin', 'superadmin'], true))
      <a class="rounded bg-indigo-700 px-4 py-2 text-white" href="{{ route('blogs.create') }}">اكتب مقال</a>
    @endif
  </header>

  @if($special_blogs->isNotEmpty())
    <section class="mb-10">
      <h2 class="mb-4 text-2xl font-bold">مقالات مميزة</h2>
      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($special_blogs as $blog)
          <article class="rounded-lg bg-white p-5 shadow">
            <h3 class="mb-2 text-lg font-semibold">{{ $blog->title }}</h3>
            <p class="mb-3">{{ $blog->short_description }}</p>
            @if($blog->reviews_avg_rate !== null)
              <p class="mb-3">التقييم {{ number_format($blog->reviews_avg_rate, 1) }}/5</p>
            @endif
            <a class="text-indigo-700 underline" href="{{ route('blogs.show', $blog) }}">عرض تفاصيل المقال</a>
          </article>
        @endforeach
      </div>
    </section>
  @endif

  <section>
    <h2 class="mb-4 text-2xl font-bold">كل المقالات</h2>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      @forelse($blogs as $blog)
        <article class="rounded-lg bg-white p-5 shadow">
          <h3 class="mb-2 text-lg font-semibold">{{ $blog->title }}</h3>
          <p class="mb-3">{{ $blog->short_description }}</p>
          <p class="mb-3">{{ $blog->reviews_avg_rate !== null ? 'التقييم '.number_format($blog->reviews_avg_rate, 1).'/5' : 'لا يوجد تقييم' }}</p>
          <a class="text-indigo-700 underline" href="{{ route('blogs.show', $blog) }}">عرض تفاصيل المقال</a>
        </article>
      @empty
        <p>لا توجد مقالات حالياً.</p>
      @endforelse
    </div>
    <div class="mt-6">{{ $blogs->links() }}</div>
  </section>
@endsection
