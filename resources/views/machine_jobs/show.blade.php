@extends('layouts.page')

@section('title', 'Job details')

@section('content_header')
    @php
        // Determine job start time in user's timezone.
        $jobStartTime = $job->created_at->timezone(Auth::user()->timezone);
    @endphp
    <h1 class="fs-3 mb-0">Job #{{ $job->id }} <small class="fs-6 text-body-secondary">Created {{ $jobStartTime->format('G:i d-m-Y') }}</small></h1>
@stop

@section('content')
    <div class="row">
        <div class="col-lg-4">
            <x-adminlte-card theme="danger" theme-mode="outline" icon="bi bi-box" :title="$job->machine->name">
                <x-slot name="toolsSlot">
                    <a href="{{ route('machines.show', [$job->machine->id]) }}" class="btn btn-primary btn-sm">Details</a>
                </x-slot>

                <dl class="mb-0">
                    <dt>Brand</dt>
                    <dd>{{ $job->machine->brand }}</dd>
                    <dt>Model</dt>
                    <dd class="mb-0">{{ $job->machine->model }}</dd>
                </dl>
            </x-adminlte-card>
        </div>
        <div class="col-lg-8">
            <x-adminlte-card theme="info" theme-mode="outline" icon="bi bi-play-circle" title="Job">
                <div class="row">
                    <div class="col-md-6">
                        @include('components.machine_jobs.status', ['job' => $job])
                    </div>
                    <div class="col-md-6">
                        @include('components.machine_jobs.timer', ['job' => $job])
                    </div>
                </div>
            </x-adminlte-card>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <x-adminlte-card theme="warning" theme-mode="outline" icon="bi bi-lightning-charge" title="Job states">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>
                                    Seconds <span class="d-none d-md-inline">remaining</span>
                                </th>
                                <th>
                                    Time <span class="d-none d-md-inline">remaining</span>
                                </th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($states as $state)
                            <tr>
                                <td>{{ $state->seconds_remaining }}</td>
                                <td>@duration($state->seconds_remaining)</td>
                                <td>
                                    @php
                                        // Determine state's creation time in user's timezone.
                                        $stateStartTime = $state->created_at->timezone(Auth::user()->timezone);
                                    @endphp
                                    {{ $stateStartTime->format('H:i:s') }}
                                    <small>
                                        {{ $stateStartTime->format('d-m-Y') }}
                                    </small>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($states->hasPages())
                    <div class="mt-3">
                        {{ $states->links() }}
                    </div>
                @endif
            </x-adminlte-card>
        </div>
    </div>
@stop
