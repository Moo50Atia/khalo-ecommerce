@extends('layouts.app')

@section('title', __('storefront.faq.title'))

@section('content')
    <header class="mx-auto mb-8 max-w-3xl text-center">
        <p class="text-sm font-bold text-emerald-800">{{ __('storefront.brand') }} <span lang="en">Khalo</span></p>
        <h1 class="mt-2 text-3xl font-extrabold text-slate-950 sm:text-4xl">{{ __('storefront.faq.title') }}</h1>
        <p class="mt-3 text-slate-600">{{ __('storefront.faq.intro') }}</p>
    </header>

    <section class="mx-auto grid max-w-4xl gap-3" aria-label="{{ __('storefront.faq.title') }}">
        @foreach(['browse', 'order', 'track', 'cancel', 'account', 'payment'] as $topic)
            <details class="group rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-sm open:border-emerald-200 open:bg-emerald-50/30">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-start text-base font-bold text-slate-950 marker:hidden">
                    <span>{{ __('storefront.faq.'.$topic.'_q') }}</span>
                    <span class="faq-chevron select-none text-xl text-emerald-800 transition-transform group-open:rotate-180" aria-hidden="true">⌄</span>
                </summary>
                <p class="mt-3 max-w-3xl border-t border-slate-100 pt-3 leading-7 text-slate-700">{{ __('storefront.faq.'.$topic.'_a') }}</p>
            </details>
        @endforeach
    </section>

    <p class="mx-auto mt-8 max-w-4xl text-center text-sm text-slate-600">
        {{ __('storefront.contact.order_help') }}
        <a class="font-bold underline" href="{{ route('contact') }}">{{ __('storefront.nav.contact') }}</a>
    </p>
@endsection
