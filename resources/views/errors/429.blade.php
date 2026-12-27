@extends('layouts.app')
@section('title', __('storefront.errors.429.title'))
@section('content')
    @include('errors.layout', ['status' => '429'])
@endsection
