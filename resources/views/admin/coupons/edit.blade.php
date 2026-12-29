@extends('layouts.app')

@section('title', __('admin.titles.coupon_edit'))

@section('content')
    <div class="mx-auto max-w-2xl space-y-5 rounded bg-white p-6 shadow-sm">
        <a class="underline" href="{{ route('admin.coupons.index') }}">كل كوبونات الخصم</a>
        <h1 class="text-2xl font-bold">تعديل كوبون الخصم</h1>
        @include('admin.coupons.form')
    </div>
@endsection
