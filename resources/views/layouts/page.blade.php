@extends('adminlte::page')

@section('meta_tags')
    @include('components.head')
@stop

@push('css')
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
@endpush

{{-- The page layout renders this stack right above the content section. --}}
@push('content')
    @include('flash::message')
@endpush
