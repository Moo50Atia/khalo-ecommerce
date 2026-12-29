@php
    $adminLinks = [
        'admin.dashboard' => 'لوحة التحكم', 'admin.products.index' => 'المنتجات',
        'admin.orders.index' => 'الطلبات', 'admin.users.index' => 'المستخدمون',
        'admin.categories.index' => 'التصنيفات', 'admin.coupons.index' => 'الكوبونات',
        'admin.blogs.index' => 'المدونة', 'admin.inventory.index' => 'المخزون',
        'admin.mfa.setup' => 'التحقق الثنائي', 'profile.edit' => 'الملف الشخصي',
    ];
    if (auth()->user()->role === 'superadmin') {
        $adminLinks += ['admin.owner.staff.index' => 'إدارة المديرين', 'admin.owner.settings.index' => 'إعدادات المتجر', 'admin.activity-logs.index' => 'سجل النشاط'];
    }
@endphp
<nav aria-label="قائمة الإدارة" dir="rtl" class="border-b bg-white px-4 py-3">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-3">
        <a class="inline-flex items-center gap-2 font-bold text-indigo-700" href="{{ route('admin.dashboard') }}">
            <x-application-logo />
            <span>الإدارة</span>
        </a>
        <div class="hidden flex-1 flex-wrap items-center gap-3 lg:flex">
            @foreach($adminLinks as $route => $label)
                <a class="rounded px-2 py-1 hover:bg-gray-100" href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>
        <details class="ml-auto lg:hidden">
            <summary class="cursor-pointer rounded border px-3 py-2">قائمة الإدارة</summary>
            <div class="grid gap-2 py-3">
                @foreach($adminLinks as $route => $label)<a class="rounded px-2 py-1 hover:bg-gray-100" href="{{ route($route) }}">{{ $label }}</a>@endforeach
            </div>
        </details>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="rounded border px-3 py-2" type="submit">تسجيل الخروج</button></form>
    </div>
</nav>
