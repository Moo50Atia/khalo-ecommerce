@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-2xl space-y-5 rounded bg-white p-6 shadow-sm">
        <a class="underline" href="{{ route('admin.coupons.index') }}">All coupons</a>
        <h1 class="text-2xl font-bold">Create coupon</h1>
        @include('admin.coupons.form')
    </div>
@endsection
