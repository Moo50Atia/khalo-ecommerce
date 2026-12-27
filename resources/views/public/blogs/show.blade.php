@extends('layouts.app')

@section('title', $blog->title)

@section('content')
    <nav class="mb-5 text-sm text-slate-600" aria-label="{{ __('storefront.blog.breadcrumb') }}">
        <a class="font-semibold underline" href="{{ route('index') }}">{{ __('storefront.nav.home') }}</a>
        <span aria-hidden="true"> / </span>
        <a class="font-semibold underline" href="{{ route('blogs.index') }}">{{ __('storefront.blog.title') }}</a>
    </nav>

    <article class="mx-auto max-w-4xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        @if($blog->image?->url && \Illuminate\Support\Facades\Storage::disk('public')->exists($blog->image->url))
            <x-image-fallback :src="$blog->image->url" :alt="__('storefront.blog.cover_alt', ['title' => $blog->title])" kind="product" class="max-h-[28rem] w-full bg-slate-50 object-cover" />
        @endif
        <header class="px-5 py-7 sm:px-9 sm:py-9">
            <p class="text-sm font-bold text-emerald-800">{{ __('storefront.blog.title') }}</p>
            <h1 class="mt-2 text-3xl font-extrabold leading-tight text-slate-950 sm:text-4xl">{{ $blog->title }}</h1>
            <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-600">
                @if($blog->author?->name)
                    <p>{{ __('storefront.blog.author') }}: {{ $blog->author->name }}</p>
                @endif
                @if($blog->published_at)
                    <p>{{ __('storefront.blog.published_at') }}: <bdi dir="ltr">{{ $blog->published_at->format('d/m/Y') }}</bdi></p>
                @endif
            </div>
            @if($blog->short_description)
                <p class="mt-5 text-lg leading-8 text-slate-700">{{ $blog->short_description }}</p>
            @endif
        </header>

        <section class="border-t border-slate-100 px-5 py-7 sm:px-9" aria-labelledby="blog-content-heading">
            <h2 id="blog-content-heading" class="text-xl font-extrabold text-slate-950">{{ __('storefront.blog.content') }}</h2>
            <div class="mt-4 whitespace-pre-line text-base leading-8 text-slate-700">{{ $blog->content }}</div>
        </section>
    </article>

    <section class="mx-auto mt-6 max-w-4xl rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8" aria-labelledby="blog-rating-heading">
        @php
            $averageRating = (float) ($blog->reviews_avg_rate ?? $blog->reviews->avg('rate') ?? 0);
            $reviews = $blog->reviews->sortByDesc('created_at');
        @endphp
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-sm font-bold text-amber-800">{{ __('storefront.blog.rating') }}</p>
                <h2 id="blog-rating-heading" class="mt-1 text-2xl font-extrabold text-slate-950">{{ __('storefront.blog.rate_title') }}</h2>
            </div>
            <p class="font-bold text-slate-700"><bdi dir="ltr">{{ number_format($averageRating, 1) }}/5</bdi> · {{ __('storefront.blog.rating_count', ['count' => $reviews->count()]) }}</p>
        </div>

        @auth
            <form method="POST" action="{{ route('blogs.rate', $blog->id) }}" class="mt-6 rounded-2xl bg-slate-50 p-4" aria-label="{{ __('storefront.blog.rate_title') }}">
                @csrf
                <fieldset>
                    <legend class="field-label">{{ __('storefront.blog.rate_label') }}</legend>
                    <div class="mt-2 flex flex-wrap gap-2" dir="ltr" role="radiogroup" aria-label="{{ __('storefront.blog.rate_label') }}">
                        @for($rating = 1; $rating <= 5; $rating++)
                            <label class="rating-choice">
                                <input class="peer sr-only" id="rate_{{ $rating }}" type="radio" name="rate" value="{{ $rating }}" required @checked((int) old('rate') === $rating)>
                                <span class="rating-star" aria-hidden="true">★</span>
                                <span class="sr-only">{{ $rating }} / 5</span>
                            </label>
                        @endfor
                    </div>
                    <x-input-error :messages="$errors->get('rate')" class="mt-2" />
                </fieldset>
                <button class="button button-primary mt-4" type="submit">{{ __('storefront.blog.submit_rating') }}</button>
            </form>
        @else
            <p class="mt-5 rounded-xl bg-slate-50 p-4 text-slate-700">
                {{ __('storefront.blog.login_to_rate') }}
                <a class="font-bold underline" href="{{ route('login') }}">{{ __('storefront.blog.login') }}</a>
            </p>
        @endauth

        <div class="mt-7 grid gap-3">
            @forelse($reviews as $review)
                <article class="rounded-xl border border-slate-200 p-4">
                    <p class="font-bold text-slate-900">{{ $review->user?->name ?? __('storefront.blog.reader') }} · <bdi dir="ltr">{{ $review->rate }}/5</bdi></p>
                    <p class="mt-1 text-xs text-slate-500"><bdi dir="ltr">{{ $review->created_at?->format('d/m/Y') }}</bdi></p>
                </article>
            @empty
                <p class="text-slate-600">{{ __('storefront.blog.no_ratings') }}</p>
            @endforelse
        </div>
    </section>
@endsection
