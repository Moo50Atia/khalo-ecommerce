<header>
    <h2 id="address-information-heading" class="text-xl font-extrabold text-slate-950">{{ __('storefront.profile.address_heading') }}</h2>
    <p class="mt-1 text-sm text-slate-600">{{ __('storefront.profile.address_intro') }}</p>
</header>

<form method="POST" action="{{ route('profile.updateAddress') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
    @csrf
    @method('PATCH')

    <div class="sm:col-span-2">
        <label for="address_line1" class="field-label">{{ __('storefront.profile.street') }}</label>
        <input id="address_line1" class="form-control" name="address_line1" type="text" value="{{ old('address_line1', $address?->address_line1 ?? '') }}" required maxlength="255" autocomplete="address-line1" @if($errors->has('address_line1')) aria-invalid="true" aria-describedby="address-line1-error" @endif>
        <x-input-error id="address-line1-error" :messages="$errors->get('address_line1')" class="mt-1" />
    </div>

    <div class="sm:col-span-2">
        <label for="address_line2" class="field-label">{{ __('storefront.profile.address_line_2') }} <span class="font-normal text-slate-500">({{ __('storefront.form.optional') }})</span></label>
        <input id="address_line2" class="form-control" name="address_line2" type="text" value="{{ old('address_line2', $address?->address_line2 ?? '') }}" maxlength="255" autocomplete="address-line2" @if($errors->has('address_line2')) aria-invalid="true" aria-describedby="address-line2-error" @endif>
        <x-input-error id="address-line2-error" :messages="$errors->get('address_line2')" class="mt-1" />
    </div>

    <div>
        <label for="city" class="field-label">{{ __('storefront.profile.city') }}</label>
        <input id="city" class="form-control" name="city" type="text" value="{{ old('city', $address?->city ?? '') }}" required maxlength="100" autocomplete="address-level2" @if($errors->has('city')) aria-invalid="true" aria-describedby="address-city-error" @endif>
        <x-input-error id="address-city-error" :messages="$errors->get('city')" class="mt-1" />
    </div>

    <div>
        <label for="state" class="field-label">{{ __('storefront.profile.state') }}</label>
        <input id="state" class="form-control" name="state" type="text" value="{{ old('state', $address?->state ?? '') }}" required maxlength="100" autocomplete="address-level1" @if($errors->has('state')) aria-invalid="true" aria-describedby="address-state-error" @endif>
        <x-input-error id="address-state-error" :messages="$errors->get('state')" class="mt-1" />
    </div>

    <div>
        <label for="postal_code" class="field-label">{{ __('storefront.profile.postal_code') }}</label>
        <input id="postal_code" class="form-control" name="postal_code" type="text" value="{{ old('postal_code', $address?->postal_code ?? '') }}" required maxlength="6" autocomplete="postal-code" inputmode="numeric" dir="ltr" @if($errors->has('postal_code')) aria-invalid="true" aria-describedby="address-postal-error" @endif>
        <x-input-error id="address-postal-error" :messages="$errors->get('postal_code')" class="mt-1" />
    </div>

    <div>
        <label for="country" class="field-label">{{ __('storefront.profile.country') }}</label>
        <input id="country" class="form-control" name="country" type="text" value="{{ old('country', $address?->country ?? '') }}" required maxlength="100" autocomplete="country-name" @if($errors->has('country')) aria-invalid="true" aria-describedby="address-country-error" @endif>
        <x-input-error id="address-country-error" :messages="$errors->get('country')" class="mt-1" />
    </div>

    <div class="sm:col-span-2">
        <button class="button button-primary" type="submit">{{ __('storefront.profile.save') }}</button>
    </div>
</form>
