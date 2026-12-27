@extends('layouts.app')

@section('title', __('storefront.contact.title'))

@section('content')
    <section class="mx-auto max-w-3xl rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
        <p class="text-sm font-bold text-emerald-800">{{ __('storefront.brand') }} <span lang="en">Khalo</span></p>
        <h1 class="mt-2 text-3xl font-extrabold text-slate-950">{{ __('storefront.contact.title') }}</h1>

        <div class="app-alert app-alert-info mt-6" role="status">
            <div>
                <h2 class="font-bold">{{ __('storefront.contact.unavailable_title') }}</h2>
                <p class="mt-1">{{ __('storefront.contact.unavailable_body') }}</p>
            </div>
        </div>

        <div class="mt-6 rounded-2xl bg-slate-50 p-5">
            <p class="text-slate-700">{{ __('storefront.contact.order_help') }}</p>
            @if(auth()->check() && auth()->user()->role === 'user')
                <a class="button button-primary mt-4" href="{{ route('user.orders') }}">{{ __('storefront.contact.view_orders') }}</a>
            @else
                <a class="button button-quiet mt-4" href="{{ route('login') }}">{{ __('storefront.nav.login') }}</a>
            @endif
        </div>
    </section>
@endsection
