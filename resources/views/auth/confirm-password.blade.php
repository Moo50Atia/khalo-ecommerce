@section('title', __('storefront.auth.confirm_title'))

<x-guest-layout>
    <div>
        <h1>{{ __('storefront.auth.confirm_title') }}</h1>
        <p class="mt-2">{{ __('storefront.auth.confirm_intro') }}</p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <div class="auth-field">
            <label class="field-label" for="password">{{ __('storefront.auth.password') }}</label>
            <input id="password" class="form-control" type="password" name="password" required autocomplete="current-password" autofocus @if($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>
        <div class="auth-actions">
            <a class="text-sm font-semibold" href="{{ route('password.request') }}">{{ __('storefront.auth.forgot_password') }}</a>
            <button class="button button-primary" type="submit">{{ __('storefront.auth.confirm') }}</button>
        </div>
    </form>
</x-guest-layout>
