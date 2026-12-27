@section('title', __('storefront.auth.register_title'))

<x-guest-layout>
    <div>
        <h1>{{ __('storefront.auth.register_title') }}</h1>
        <p class="mt-2">{{ __('storefront.auth.register_intro') }}</p>
    </div>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="auth-field">
            <label class="field-label" for="name">{{ __('storefront.auth.name') }}</label>
            <input id="name" class="form-control" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" @if($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif>
            <x-input-error id="name-error" :messages="$errors->get('name')" />
        </div>

        <div class="auth-field">
            <label class="field-label" for="email">{{ __('storefront.auth.email') }}</label>
            <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" inputmode="email" dir="ltr" @if($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <div class="auth-field">
            <label class="field-label" for="phone">{{ __('storefront.auth.phone') }} <span class="font-normal text-slate-500">({{ __('storefront.form.optional') }})</span></label>
            <input id="phone" class="form-control" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel" dir="ltr" @if($errors->has('phone')) aria-invalid="true" aria-describedby="phone-error" @endif>
            <x-input-error id="phone-error" :messages="$errors->get('phone')" />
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
            <a class="text-sm font-semibold" href="{{ route('login') }}">{{ __('storefront.auth.already_registered') }}</a>
            <button class="button button-primary" type="submit">{{ __('storefront.nav.register') }}</button>
        </div>
    </form>
</x-guest-layout>
