@extends('layouts.app')
@section('title', __('storefront.errors.404.title'))
@section('content')
    @include('errors.layout', ['status' => '404'])
@endsection
