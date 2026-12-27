@extends('layouts.app')
@section('title', __('storefront.errors.403.title'))
@section('content')
    @include('errors.layout', ['status' => '403'])
@endsection
