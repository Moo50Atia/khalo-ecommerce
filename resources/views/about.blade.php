@extends('layouts.app')

@section('title', __('storefront.about.title'))

@section('content')
    <article class="overflow-hidden rounded-3xl border border-emerald-100 bg-white shadow-sm">
        <header class="bg-gradient-to-bl from-emerald-50 via-white to-amber-50 px-6 py-10 sm:px-10 sm:py-14">
            <p class="text-sm font-bold text-emerald-800">{{ __('storefront.brand') }} <span lang="en">Khalo</span></p>
            <h1 class="mt-2 text-3xl font-extrabold text-slate-950 sm:text-4xl">{{ __('storefront.about.title') }}</h1>
            <p class="mt-4 max-w-3xl text-lg leading-8 text-slate-700">{{ __('storefront.about.intro') }}</p>
        </header>

        <section class="px-6 py-8 sm:px-10" aria-labelledby="how-it-works-heading">
            <h2 id="how-it-works-heading" class="text-2xl font-extrabold text-slate-950">{{ __('storefront.about.how_it_works') }}</h2>
            <ol class="mt-6 grid gap-4 md:grid-cols-3">
                @foreach(['step_browse', 'step_order', 'step_follow'] as $index => $step)
                    <li class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                        <span class="inline-grid h-9 w-9 place-items-center rounded-full bg-emerald-100 font-extrabold text-emerald-900" aria-hidden="true">{{ $index + 1 }}</span>
                        <p class="mt-3 text-slate-700">{{ __('storefront.about.'.$step) }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="flex flex-wrap gap-3 border-t border-slate-100 px-6 py-6 sm:px-10">
            <a class="button button-primary" href="{{ route('products.index') }}">{{ __('storefront.home.browse_short') }}</a>
            <a class="button button-quiet" href="{{ route('faq') }}">{{ __('storefront.nav.faq') }}</a>
        </div>
    </article>
@endsection
