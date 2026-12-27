@section('title', __('storefront.auth.login_title'))

<x-guest-layout>
    <div>
        <h1>{{ __('storefront.auth.login_title') }}</h1>
        <p class="mt-2">{{ __('storefront.auth.login_intro') }}</p>
    </div>

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="auth-field">
            <label class="field-label" for="email">{{ __('storefront.auth.email') }}</label>
            <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" inputmode="email" dir="ltr" @if($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <div class="auth-field">
            <label class="field-label" for="password">{{ __('storefront.auth.password') }}</label>
            <input id="password" class="form-control" type="password" name="password" required autocomplete="current-password" @if($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>

        <label for="remember_me" class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input id="remember_me" class="h-4 w-4 rounded border-slate-300" type="checkbox" name="remember" value="1" @checked(old('remember'))>
            <span>{{ __('storefront.auth.remember') }}</span>
        </label>

        <div class="auth-actions">
            <button class="button button-primary" type="submit">{{ __('storefront.nav.login') }}</button>
            <a class="text-sm font-semibold" href="{{ route('password.request') }}">{{ __('storefront.auth.forgot_password') }}</a>
        </div>
    </form>

    <div class="auth-links">
        <a href="{{ route('register') }}">{{ __('storefront.auth.need_account') }}</a>
    </div>
</x-guest-layout>
