@extends('layouts.app')

@section('title', __('storefront.profile.title'))

@section('content')
    <header class="mb-7">
        <p class="text-sm font-bold text-emerald-800">{{ __('storefront.nav.account') }}</p>
        <h1 class="mt-1 text-3xl font-extrabold text-slate-950">{{ __('storefront.profile.title') }}</h1>
        <p class="mt-2 text-slate-600">{{ __('storefront.profile.intro') }}</p>
    </header>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1.15fr)_minmax(18rem,0.85fr)]">
        <div class="grid gap-4">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="personal-information-heading">
                @include('profile.partials.update-profile-information-form')
            </section>

            @if($user->role === 'user')
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="address-information-heading">
                    @include('profile.partials.update-address-form')
                </section>
            @endif
        </div>

        <aside class="grid content-start gap-4">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="password-information-heading">
                @include('profile.partials.update-password-form')
            </section>

            @if(in_array($user->role, ['user', 'vendor'], true))
                <section class="rounded-2xl border border-red-100 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="delete-account-heading">
                    @include('profile.partials.delete-user-form')
                </section>
            @endif
        </aside>
    </div>
@endsection
