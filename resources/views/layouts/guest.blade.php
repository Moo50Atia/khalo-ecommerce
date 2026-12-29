<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" data-loading-label="{{ __('storefront.form.submitting') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f8fafc">
    <title>@hasSection('title')@yield('title') · {{ __('storefront.brand') }}@else{{ __('storefront.brand') }}@endif</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/masalla-mark.svg') }}">
    <link rel="stylesheet" href="{{ vite_asset('resources/css/app.css') }}">
    <script type="module" src="{{ vite_asset('resources/js/app.js') }}"></script>
</head>
<body class="auth-body storefront">
    <div class="auth-shell">
        <header class="auth-header">
            <a href="{{ route('index') }}" class="brand-link" aria-label="{{ __('storefront.brand') }} — {{ __('storefront.nav.home') }}">
                <x-application-logo class="text-3xl" />
            </a>
            <a href="{{ route('products.index') }}" class="auth-return">{{ __('storefront.nav.continue_shopping') }}</a>
        </header>
        <main id="main-content" class="auth-main" tabindex="-1">
            <div class="auth-intro">
                <span class="auth-eyebrow">{{ __('storefront.brand') }}</span>
                <p>{{ __('storefront.auth.welcome') }}</p>
            </div>
            <x-flash-messages />
            <section class="auth-card">
                {{ $slot }}
            </section>
        </main>
        <footer class="auth-footer">
            <a href="{{ route('faq') }}">{{ __('storefront.nav.faq') }}</a>
            <a href="{{ route('contact') }}">{{ __('storefront.nav.contact') }}</a>
            <span>{{ __('storefront.brand') }}</span>
        </footer>
    </div>
    @yield('script')
</body>
</html>
