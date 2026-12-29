<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" data-loading-label="{{ __('storefront.form.submitting') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f8fafc">
    <meta name="description" content="@yield('meta_description', __('storefront.meta_description'))">
    <title>@hasSection('title')@yield('title') · {{ __('storefront.brand') }}@else{{ __('storefront.brand') }}@endif</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/masalla-mark.svg') }}">
    <link rel="stylesheet" href="{{ vite_asset('resources/css/app.css') }}">
    <script type="module" src="{{ vite_asset('resources/js/app.js') }}"></script>
    @yield('style')
</head>
<body class="app-body @unless(auth()->check() && in_array(auth()->user()->role, ['admin', 'superadmin'], true)) storefront @endunless">
    <div class="app-shell">
        @if(auth()->check() && in_array(auth()->user()->role, ['admin', 'superadmin'], true))
            @include('layouts.admin-navigation')
        @else
            @include('layouts.navigation')
        @endif

        @yield('header')

        <main id="main-content" class="app-main" tabindex="-1">
            <x-flash-messages />
            @yield('content')
        </main>

        <footer class="site-footer" dir="rtl">
            <div class="site-footer-inner">
                <a class="footer-brand" href="{{ route('index') }}">{{ __('storefront.brand') }}</a>
                <nav aria-label="{{ __('storefront.nav.information') }}" class="footer-links">
                    <a href="{{ route('about') }}">{{ __('storefront.nav.about') }}</a>
                    <a href="{{ route('contact') }}">{{ __('storefront.nav.contact') }}</a>
                    <a href="{{ route('faq') }}">{{ __('storefront.nav.faq') }}</a>
                    <a href="{{ url('/policy') }}">{{ __('storefront.nav.policies') }}</a>
                </nav>
            </div>
        </footer>
    </div>
    @yield('script')
</body>
</html>
