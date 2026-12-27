@props(['status'])

@if ($status)
    @php
        $message = match ($status) {
            'profile-updated' => __('storefront.profile.saved'),
            'password-updated' => __('storefront.profile.password_saved'),
            'verification-link-sent' => __('storefront.auth.verification_resent'),
            'passwords.sent' => __('passwords.sent'),
            'passwords.reset' => __('passwords.reset'),
            default => __('storefront.messages.completed'),
        };
    @endphp
    <div role="status" aria-live="polite" {{ $attributes->merge(['class' => 'app-alert app-alert-success']) }}>
        {{ $message }}
    </div>
@endif
