@extends('layouts.page')

@section('title', 'Machines')

@section('content_header')
    <h1 class="fs-3 mb-0">Machines</h1>
@stop

@section('content')
    <x-adminlte-card theme="primary" theme-mode="outline" title="Create a new machine">
        <form method="POST" action="{{ route('machines.store') }}">
            @csrf

            <x-adminlte-input name="name" label="Name" enable-old-support/>
            <x-adminlte-input name="brand" label="Brand" enable-old-support/>
            <x-adminlte-input name="model" label="Model" enable-old-support/>

            <x-adminlte-button type="submit" theme="primary" label="Create"/>
        </form>
    </x-adminlte-card>
@stop
