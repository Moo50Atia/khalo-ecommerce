@section('title', __('storefront.auth.reset_title'))

<x-guest-layout>
    <div>
        <h1>{{ __('storefront.auth.reset_title') }}</h1>
        <p class="mt-2">{{ __('storefront.auth.reset_intro') }}</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="auth-field">
            <label class="field-label" for="email">{{ __('storefront.auth.email') }}</label>
            <input id="email" class="form-control" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username" inputmode="email" dir="ltr" @if($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <div class="auth-field">
            <label class="field-label" for="password">{{ __('storefront.auth.password') }}</label>
            <input id="password" class="form-control" type="password" name="password" required autocomplete="new-password" @if($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>

        <div class="auth-field">
            <label class="field-label" for="password_confirmation">{{ __('storefront.auth.password_confirmation') }}</label>
            <input id="password_confirmation" class="form-control" type="password" name="password_confirmation" required autocomplete="new-password" @if($errors->has('password_confirmation')) aria-invalid="true" aria-describedby="password-confirmation-error" @endif>
            <x-input-error id="password-confirmation-error" :messages="$errors->get('password_confirmation')" />
        </div>

        <div class="auth-actions">
            <a class="text-sm font-semibold" href="{{ route('login') }}">{{ __('storefront.nav.login') }}</a>
            <button class="button button-primary" type="submit">{{ __('storefront.auth.reset_password') }}</button>
        </div>
    </form>
</x-guest-layout>
