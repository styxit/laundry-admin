@extends('layouts.page')

@section('title', 'Machines')

@section('content_header')
    <h1 class="fs-3 mb-0">
        Machines
        <a href="{{ route('machines.create') }}" class="btn btn-primary btn-sm float-end">Add new machine</a>
    </h1>
@stop

@section('content')
    @foreach ($machines as $machine)
        <div class="row">
            <div class="col-md-4">
                <x-adminlte-card theme="danger" theme-mode="outline" icon="bi bi-box" :title="$machine->name">
                    <x-slot name="toolsSlot">
                        <a href="{{ route('machines.show', [$machine->id]) }}" class="btn btn-primary btn-sm">Details</a>
                    </x-slot>

                    <dl class="mb-0">
                        <dt>Brand</dt>
                        <dd>{{ $machine->brand }}</dd>
                        <dt>Model</dt>
                        <dd class="mb-0">{{ $machine->model }}</dd>
                    </dl>
                </x-adminlte-card>
            </div>
            <div class="col-md-8">
                @if (!$machine->jobs->isEmpty())
                    <x-adminlte-card theme="info" theme-mode="outline" icon="bi bi-play-circle">
                        <x-slot name="titleSlot">
                            Latest job <small class="text-body-secondary">Job # {{ $machine->jobs->first()->id }}</small>
                        </x-slot>
                        <x-slot name="toolsSlot">
                            <a href="{{ route('machine_job.show', [$machine->jobs->first()->id]) }}" class="btn btn-primary btn-sm">Details</a>
                        </x-slot>

                        <div class="row">
                            <div class="col-md-6">
                                @include('components.machine_jobs.status', ['job' => $machine->jobs->first()])
                            </div>
                            <div class="col-md-6">
                                @include('components.machine_jobs.timer', ['job' => $machine->jobs->first()])
                            </div>
                        </div>
                    </x-adminlte-card>
                @endif
            </div>
        </div>
    @endforeach
@stop
