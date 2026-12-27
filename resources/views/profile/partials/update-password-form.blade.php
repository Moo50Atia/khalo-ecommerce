<header>
    <h2 id="password-information-heading" class="text-xl font-extrabold text-slate-950">{{ __('storefront.profile.password_heading') }}</h2>
    <p class="mt-1 text-sm text-slate-600">{{ __('storefront.profile.password_intro') }}</p>
</header>

<form method="POST" action="{{ route('password.update') }}" class="mt-5 grid gap-4">
    @csrf
    @method('PUT')

    <div>
        <label for="update_password_current_password" class="field-label">{{ __('storefront.profile.current_password') }}</label>
        <input id="update_password_current_password" class="form-control" name="current_password" type="password" autocomplete="current-password" required @if($errors->updatePassword->has('current_password')) aria-invalid="true" aria-describedby="current-password-error" @endif>
        <x-input-error id="current-password-error" :messages="$errors->updatePassword->get('current_password')" class="mt-1" />
    </div>

    <div>
        <label for="update_password_password" class="field-label">{{ __('storefront.profile.new_password') }}</label>
        <input id="update_password_password" class="form-control" name="password" type="password" autocomplete="new-password" required @if($errors->updatePassword->has('password')) aria-invalid="true" aria-describedby="new-password-error" @endif>
        <x-input-error id="new-password-error" :messages="$errors->updatePassword->get('password')" class="mt-1" />
    </div>

    <div>
        <label for="update_password_password_confirmation" class="field-label">{{ __('storefront.auth.password_confirmation') }}</label>
        <input id="update_password_password_confirmation" class="form-control" name="password_confirmation" type="password" autocomplete="new-password" required @if($errors->updatePassword->has('password_confirmation')) aria-invalid="true" aria-describedby="password-confirmation-error" @endif>
        <x-input-error id="password-confirmation-error" :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1" />
    </div>

    <div>
        <button class="button button-primary" type="submit">{{ __('storefront.profile.update_password') }}</button>
    </div>
</form>
