@section('title', __('storefront.auth.forgot_title'))

<x-guest-layout>
    <div>
        <h1>{{ __('storefront.auth.forgot_title') }}</h1>
        <p class="mt-2">{{ __('storefront.auth.forgot_intro') }}</p>
    </div>

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="auth-field">
            <label class="field-label" for="email">{{ __('storefront.auth.email') }}</label>
            <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" inputmode="email" dir="ltr" @if($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>
        <div class="auth-actions">
            <a class="text-sm font-semibold" href="{{ route('login') }}">{{ __('storefront.nav.login') }}</a>
            <button class="button button-primary" type="submit">{{ __('storefront.auth.send_reset_link') }}</button>
        </div>
    </form>
</x-guest-layout>
