@extends('layouts.app')
@section('title', __('storefront.errors.500.title'))
@section('content')
    @include('errors.layout', ['status' => '500'])
@endsection
