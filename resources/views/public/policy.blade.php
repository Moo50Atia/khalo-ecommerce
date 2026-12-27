@extends('layouts.app')
@section('title', __('storefront.nav.policies'))
@section('content')
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-3xl font-extrabold text-slate-950">{{ __('storefront.nav.policies') }}</h1>
        <p class="mt-4 text-slate-600">لم تُنشر سياسات المتجر بعد.</p>
    </section>
@endsection
