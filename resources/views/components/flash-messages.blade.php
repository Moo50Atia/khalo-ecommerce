@php
    $alerts = [
        ['key' => 'success', 'tone' => 'success'],
        ['key' => 'done', 'tone' => 'success'],
        ['key' => 'info', 'tone' => 'info'],
        ['key' => 'warning', 'tone' => 'warning'],
        ['key' => 'error', 'tone' => 'error'],
    ];
@endphp

<div class="mx-auto mb-5 grid max-w-7xl gap-3" aria-live="polite" aria-atomic="true">
    <x-auth-session-status :status="session('status')" />
    @foreach($alerts as $alert)
        @if(session($alert['key']))
            <div class="app-alert app-alert-{{ $alert['tone'] }}" role="{{ $alert['tone'] === 'error' ? 'alert' : 'status' }}">
                <span>{{ session($alert['key']) }}</span>
            </div>
        @endif
    @endforeach

    @if(isset($errors) && $errors->any())
        <section class="app-alert app-alert-error" role="alert" aria-labelledby="validation-summary-title" tabindex="-1">
            <div>
                <h2 id="validation-summary-title" class="font-bold">{{ __('storefront.validation.title') }}</h2>
                <p class="mt-1">{{ __('storefront.validation.intro', ['count' => $errors->count()]) }}</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
</div>
