@extends('layouts.app')
@section('title', __('storefront.errors.419.title'))
@section('content')
    @include('errors.layout', ['status' => '419'])
@endsection
