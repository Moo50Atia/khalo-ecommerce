<header>
    <h2 id="delete-account-heading" class="text-xl font-extrabold text-slate-950">{{ __('storefront.profile.delete_heading') }}</h2>
    <p class="mt-1 text-sm leading-6 text-slate-600">{{ __('storefront.profile.delete_intro') }}</p>
    <p class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">{{ __('storefront.profile.delete_warning') }}</p>
</header>

<button type="button" class="button button-danger mt-4" aria-haspopup="dialog" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">
    {{ __('storefront.profile.delete_heading') }}
</button>

<x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" :ariaLabel="__('storefront.profile.delete_heading')" focusable>
    <form method="POST" action="{{ route('profile.destroy') }}" class="grid gap-4 p-5 sm:p-7">
        @csrf
        @method('DELETE')

        <div>
            <h3 class="text-xl font-extrabold text-slate-950">{{ __('storefront.profile.delete_confirm_title') }}</h3>
            <p class="mt-2 text-sm leading-6 text-slate-600">{{ __('storefront.profile.delete_confirm_intro') }}</p>
        </div>

        <div>
            <label for="delete-account-password" class="field-label">{{ __('storefront.auth.password') }}</label>
            <input id="delete-account-password" name="password" type="password" class="form-control" autocomplete="current-password" required @if($errors->userDeletion->has('password')) aria-invalid="true" aria-describedby="delete-account-password-error" @endif>
            <x-input-error id="delete-account-password-error" :messages="$errors->userDeletion->get('password')" class="mt-1" />
        </div>

        <div class="flex flex-wrap justify-end gap-2">
            <button type="button" class="button button-quiet" x-on:click="$dispatch('close')">{{ __('storefront.form.cancel') }}</button>
            <button type="submit" class="button button-danger">{{ __('storefront.profile.delete_confirm_action') }}</button>
        </div>
    </form>
</x-modal>
