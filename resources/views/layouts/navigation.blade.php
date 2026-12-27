@php
    $links = ['products.index' => 'المنتجات', 'blogs.index' => 'المدونة'];
    if (auth()->check()) {
        if (auth()->user()->role === 'user') {
            $links += ['user.dashboard' => 'لوحة حسابي'];
        }
        $links += ['user.cart' => 'السلة', 'user.wishlist' => 'المفضلة', 'user.orders' => 'طلباتي', 'profile.edit' => 'الملف الشخصي'];
    } else {
        $links += ['login' => 'تسجيل الدخول', 'register' => 'إنشاء حساب'];
    }
@endphp
<nav aria-label="القائمة الرئيسية" dir="rtl" class="border-b bg-white px-4 py-3">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-4">
        <a class="font-bold text-indigo-700" href="{{ route('index') }}">خالو</a>
        <div class="hidden flex-1 flex-wrap items-center gap-3 md:flex">
            @foreach($links as $route => $label)
                <a class="rounded px-2 py-1 hover:bg-gray-100" href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>
        <details class="ml-auto md:hidden">
            <summary class="cursor-pointer rounded border px-3 py-2">القائمة</summary>
            <div class="grid gap-2 py-3">
                @foreach($links as $route => $label)<a class="rounded px-2 py-1 hover:bg-gray-100" href="{{ route($route) }}">{{ $label }}</a>@endforeach
                @auth
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="rounded border px-3 py-2" type="submit">تسجيل الخروج</button></form>
                @endauth
            </div>
        </details>
        @auth
            <form class="hidden md:block" method="POST" action="{{ route('logout') }}">@csrf<button class="rounded border px-3 py-2" type="submit">تسجيل الخروج</button></form>
        @endauth
    </div>
</nav>
