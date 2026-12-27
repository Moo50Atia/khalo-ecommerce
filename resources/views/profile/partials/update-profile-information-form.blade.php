<header>
    <h2 id="personal-information-heading" class="text-xl font-extrabold text-slate-950">{{ __('storefront.profile.personal_heading') }}</h2>
    <p class="mt-1 text-sm text-slate-600">{{ __('storefront.profile.personal_intro') }}</p>
</header>

<form method="POST" action="{{ route('profile.updatePersonal') }}" class="mt-5 grid gap-4">
    @csrf
    @method('PATCH')

    <div>
        <label for="name" class="field-label">{{ __('storefront.auth.name') }}</label>
        <input id="name" class="form-control" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name" @if($errors->has('name')) aria-invalid="true" aria-describedby="profile-name-error" @endif>
        <x-input-error id="profile-name-error" :messages="$errors->get('name')" class="mt-1" />
    </div>

    <div>
        <label for="email" class="field-label">{{ __('storefront.auth.email') }}</label>
        <input id="email" class="form-control" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email" inputmode="email" dir="ltr" @if($errors->has('email')) aria-invalid="true" aria-describedby="profile-email-error" @endif>
        <x-input-error id="profile-email-error" :messages="$errors->get('email')" class="mt-1" />
        <p class="field-help">{{ __('storefront.profile.email_note') }}</p>
    </div>

    <div>
        <button class="button button-primary" type="submit">{{ __('storefront.profile.save') }}</button>
    </div>
</form>
