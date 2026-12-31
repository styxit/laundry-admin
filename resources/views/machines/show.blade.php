@extends('layouts.page')

@section('title', $machine->name)

@section('content_header')
    <h1 class="fs-3 mb-0">{{ $machine->name }} <small class="fs-6 text-body-secondary">Machine details</small></h1>
@stop

@section('content')
    <div class="row">
        <div class="col-lg-4">
            <x-adminlte-card theme="danger" theme-mode="outline" icon="bi bi-box" :title="$machine->name">
                <dl class="mb-0">
                    <dt>Brand</dt>
                    <dd>{{ $machine->brand }}</dd>
                    <dt>Model</dt>
                    <dd>{{ $machine->model }}</dd>
                    <dt>Integration token</dt>
                    <dd class="mb-0 text-break">{{ $machine->token }}</dd>
                </dl>
            </x-adminlte-card>

            @if (!$machine->jobs->isEmpty())
                <x-adminlte-card theme="info" theme-mode="outline" icon="bi bi-play-circle" title="Latest job">
                    <x-slot name="toolsSlot">
                        <a href="{{ route('machine_job.show', [$machine->jobs->first()->id]) }}" class="btn btn-primary btn-sm">Details</a>
                    </x-slot>

                    @include('components.machine_jobs.status', ['job' => $machine->jobs->first()])
                    @include('components.machine_jobs.timer', ['job' => $machine->jobs->first()])
                </x-adminlte-card>
            @endif
        </div>
        <div class="col-lg-8">
            <x-adminlte-card theme="warning" theme-mode="outline" icon="bi bi-play-circle" title="Jobs">
                @if($machine->jobs->isEmpty())
                    <blockquote class="border-start border-4 ps-3 mb-0">
                        <p class="mb-0">There are no jobs for this machine.</p>
                    </blockquote>
                @else
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <tr>
                                <th>Started</th>
                                <th>Duration</th>
                                <th>Remaining</th>
                                <th>State</th>
                            </tr>
                            @foreach ($machine->jobs as $job)
                                <tr>
                                    <td><a href="{{ route('machine_job.show', [$job->id]) }}">{{ $job->created_at->timezone(Auth::user()->timezone)->format('d-m-Y G:i:s') }}</a></td>
                                    <td>@duration($job->duration)</td>
                                    <td>@duration($job->states->first()->seconds_remaining)</td>
                                    <td>
                                        @include('components.machine_jobs.icon', ['job' => $job, 'showText' => true])
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    </div>
                @endif
            </x-adminlte-card>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <x-adminlte-card theme="info" theme-mode="outline" icon="bi bi-lightning-charge" title="States">
                @if($machine->states->isEmpty())
                    <blockquote class="border-start border-4 ps-3 mb-0">
                        <p class="mb-1">This machine has not yet received any state updates.</p>
                        <footer class="blockquote-footer mt-0 mb-0">Configure the <cite title="machine integration">machine integration</cite> to get started.</footer>
                    </blockquote>
                @else
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <tr>
                                <th>Remaining seconds</th>
                                <th>Remaining time</th>
                                <th>Created</th>
                                <th>Job</th>
                            </tr>
                            @foreach ($machine->states as $state)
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
                                    <td>
                                        @if($state->job)
                                            <a href="{{ route('machine_job.show', [$state->job->id]) }}">{{ $state->job->id }}</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    </div>
                @endif
            </x-adminlte-card>
        </div>
    </div>
@stop
