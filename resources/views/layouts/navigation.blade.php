@php
    $isCustomer = auth()->check() && auth()->user()->role === 'user';
    $cartRoute = $isCustomer ? 'user.cart' : 'guest.cart.index';
    $guestCartCount = array_sum(array_map('intval', (array) session('guest_cart.items', [])));
    $links = [
        ['route' => 'products.index', 'label' => __('storefront.nav.products')],
        ['route' => 'blogs.index', 'label' => __('storefront.nav.blog')],
    ];

    if (Route::has($cartRoute)) {
        $links[] = ['route' => $cartRoute, 'label' => __('storefront.nav.cart'), 'count' => $isCustomer ? null : $guestCartCount];
    }

    if ($isCustomer) {
        $links[] = ['route' => 'user.dashboard', 'label' => __('storefront.nav.account')];
        $links[] = ['route' => 'user.wishlist', 'label' => __('storefront.nav.wishlist')];
        $links[] = ['route' => 'user.orders', 'label' => __('storefront.nav.orders')];
        $links[] = ['route' => 'profile.edit', 'label' => __('storefront.nav.profile')];
    }
@endphp

<a href="#main-content" class="skip-link">{{ __('storefront.nav.skip') }}</a>
<header class="site-header" dir="rtl">
    <nav aria-label="{{ __('storefront.nav.primary') }}" class="site-nav">
        <div class="site-nav-inner">
            <a class="brand-link" href="{{ route('index') }}" aria-label="{{ __('storefront.brand') }} — {{ __('storefront.nav.home') }}">
                <x-application-logo />
            </a>

            <div class="site-nav-links site-nav-desktop" aria-label="{{ __('storefront.nav.primary') }}">
                @foreach($links as $link)
                    @if(Route::has($link['route']))
                        <a class="site-nav-link" href="{{ route($link['route']) }}" @if(request()->routeIs($link['route'])) aria-current="page" @endif>
                            <span>{{ $link['label'] }}</span>
                            @if(($link['count'] ?? 0) > 0)
                                <span class="nav-count" aria-label="{{ __('storefront.nav.cart_count', ['count' => $link['count']]) }}">{{ $link['count'] }}</span>
                            @endif
                        </a>
                    @endif
                @endforeach
            </div>

            <div class="site-nav-actions site-nav-desktop">
                @guest
                    <a class="button button-quiet" href="{{ route('login') }}">{{ __('storefront.nav.login') }}</a>
                    <a class="button button-primary" href="{{ route('register') }}">{{ __('storefront.nav.register') }}</a>
                @else
                    <span class="nav-greeting">{{ __('storefront.nav.greeting', ['name' => auth()->user()->name]) }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="button button-quiet" type="submit">{{ __('storefront.nav.logout') }}</button>
                    </form>
                @endguest
            </div>

            <details class="site-menu site-menu-mobile">
                <summary aria-label="{{ __('storefront.nav.open_menu') }}">
                    <span class="menu-icon" aria-hidden="true"><span></span><span></span><span></span></span>
                    <span>{{ __('storefront.nav.menu') }}</span>
                </summary>
                <div class="site-menu-panel">
                    @foreach($links as $link)
                        @if(Route::has($link['route']))
                            <a class="site-menu-link" href="{{ route($link['route']) }}" @if(request()->routeIs($link['route'])) aria-current="page" @endif>
                                <span>{{ $link['label'] }}</span>
                                @if(($link['count'] ?? 0) > 0)<span class="nav-count" aria-label="{{ __('storefront.nav.cart_count', ['count' => $link['count']]) }}">{{ $link['count'] }}</span>@endif
                            </a>
                        @endif
                    @endforeach
                    @guest
                        <a class="site-menu-link" href="{{ route('login') }}">{{ __('storefront.nav.login') }}</a>
                        <a class="button button-primary mt-2" href="{{ route('register') }}">{{ __('storefront.nav.register') }}</a>
                    @else
                        <p class="nav-greeting">{{ __('storefront.nav.greeting', ['name' => auth()->user()->name]) }}</p>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="button button-quiet w-full" type="submit">{{ __('storefront.nav.logout') }}</button>
                        </form>
                    @endguest
                </div>
            </details>
        </div>
    </nav>
</header>
