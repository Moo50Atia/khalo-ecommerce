@extends('layouts.app')
@section('title', __('storefront.errors.503.title'))
@section('content')
    @include('errors.layout', ['status' => '503'])
@endsection
