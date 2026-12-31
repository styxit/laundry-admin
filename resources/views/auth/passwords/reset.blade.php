@extends('adminlte::auth.passwords.reset')

@section('meta_tags')
    @include('components.head')
@stop

@push('css')
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
@endpush

{{-- This stack is rendered at the end of the body, the credits are positioned by their own style. --}}
@push('js')
    @include('components.unsplash_credits')
@endpush
