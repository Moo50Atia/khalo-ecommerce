@extends('layouts.app')

@section('title', __('storefront.blog.title'))

@section('content')
    <header class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-bold text-emerald-800">{{ __('storefront.brand') }} <span lang="en">Khalo</span></p>
            <h1 class="mt-1 text-3xl font-extrabold text-slate-950">{{ __('storefront.blog.title') }}</h1>
            <p class="mt-2 text-slate-600">{{ __('storefront.blog.intro') }}</p>
        </div>
        @if(in_array(auth()->user()?->role, ['admin', 'superadmin'], true) && Route::has('blogs.create'))
            <a class="button button-primary" href="{{ route('blogs.create') }}">{{ __('storefront.blog.create') }}</a>
        @endif
    </header>

    @if($special_blogs->isNotEmpty())
        <section class="mb-10" aria-labelledby="featured-blogs-heading">
            <h2 id="featured-blogs-heading" class="mb-4 text-2xl font-extrabold text-slate-950">{{ __('storefront.blog.featured') }}</h2>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach($special_blogs as $blog)
                    <article class="rounded-2xl border border-emerald-100 bg-gradient-to-br from-white to-emerald-50 p-5 shadow-sm">
                        <p class="text-sm font-semibold text-emerald-800">{{ __('storefront.blog.featured') }}</p>
                        <h3 class="mt-2 text-xl font-bold text-slate-950">{{ $blog->title }}</h3>
                        <p class="mt-2 line-clamp-3 text-slate-700">{{ $blog->short_description }}</p>
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                            <span class="text-sm text-slate-600">
                                @if($blog->reviews_avg_rate !== null)
                                    {{ __('storefront.blog.rating') }} <bdi dir="ltr">{{ number_format($blog->reviews_avg_rate, 1) }}/5</bdi>
                                @else
                                    {{ __('storefront.blog.no_rating') }}
                                @endif
                            </span>
                            <a class="font-bold underline" href="{{ route('blogs.show', $blog) }}">{{ __('storefront.blog.read') }}</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section aria-labelledby="all-blogs-heading">
        <h2 id="all-blogs-heading" class="mb-4 text-2xl font-extrabold text-slate-950">{{ __('storefront.blog.all') }}</h2>
        @if($blogs->isNotEmpty())
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($blogs as $blog)
                    <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="text-lg font-bold leading-7 text-slate-950">{{ $blog->title }}</h3>
                        <p class="mt-2 line-clamp-4 text-sm leading-7 text-slate-700">{{ $blog->short_description }}</p>
                        <div class="mt-auto flex items-center justify-between gap-3 pt-5">
                            <span class="text-sm text-slate-600">
                                @if($blog->reviews_avg_rate !== null)
                                    {{ __('storefront.blog.rating') }} <bdi dir="ltr">{{ number_format($blog->reviews_avg_rate, 1) }}/5</bdi>
                                @else
                                    {{ __('storefront.blog.no_rating') }}
                                @endif
                            </span>
                            <a class="font-bold underline" href="{{ route('blogs.show', $blog) }}">{{ __('storefront.blog.read') }}</a>
                        </div>
                    </article>
                @endforeach
            </div>
            <nav class="mt-8" aria-label="{{ __('storefront.blog.pagination') }}">{{ $blogs->links() }}</nav>
        @else
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600">{{ __('storefront.blog.no_articles') }}</div>
        @endif
    </section>
@endsection
