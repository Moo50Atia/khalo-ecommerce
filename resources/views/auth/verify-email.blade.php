@section('title', __('storefront.auth.verify_title'))

<x-guest-layout>
    <div>
        <h1>{{ __('storefront.auth.verify_title') }}</h1>
        <p class="mt-2">{{ __('storefront.auth.verify_intro') }}</p>
    </div>

    <div class="app-alert app-alert-info" role="note">
        {{ __('storefront.auth.verification_optional') }}
    </div>

    <div class="auth-actions">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="button button-primary" type="submit">{{ __('storefront.auth.resend_verification') }}</button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="button button-quiet" type="submit">{{ __('storefront.auth.logout') }}</button>
        </form>
    </div>
</x-guest-layout>
