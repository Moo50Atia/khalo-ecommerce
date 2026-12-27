
    <!DOCTYPE html >
    <html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'E-Commerce') }}</title>

        <!-- Tailwind & Animations -->
        {{-- @vite(['resources/css/app.css', 'resources/js/app.js']) --}}
        
        <link rel="stylesheet" href="{{ vite_asset('resources/css/app.css') }}">
        <script type="module" src="{{ vite_asset('resources/js/app.js') }}"></script>
        @yield('style')
    </head>
    <body class="bg-gray-50 text-gray-800">
        <div class="min-h-screen">
            @if (Auth::user() && in_array(Auth::user()->role, ['admin', 'superadmin'], true))
                @include('layouts.admin-navigation')
            @elseif (Auth::user())
                @include('layouts.navigation')
                @else
                @include('layouts.navigation')

            @endif
        
            
            @yield('header')

            <main class="max-w-7xl mx-auto p-4" data-aos="fade-up">
                @foreach(['success', 'done', 'error'] as $key)
                    @if(session($key))<p role="status" class="mb-4 rounded border p-3">{{ session($key) }}</p>@endif
                @endforeach
                @if($errors->any())
                    <ul role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-red-800">
                        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                @endif
            {{-- <main class="mx-auto px-4 py-12" data-aos="fade-up"> --}}
                @yield('content')
            </main>
            <footer class="border-t bg-white px-4 py-4">
                <nav aria-label="معلومات المتجر" class="mx-auto flex max-w-7xl flex-wrap gap-4">
                    <a href="{{ route('about') }}">من نحن</a>
                    <a href="{{ route('contact') }}">اتصل بنا</a>
                    <a href="{{ route('faq') }}">الأسئلة الشائعة</a>
                    <a href="{{ url('/policy') }}">سياسة الخصوصية</a>
                </nav>
            </footer>
        </div>
        {{-- <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script> --}}

        @yield('script')
    </body>
    </html>

