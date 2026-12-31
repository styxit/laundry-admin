@extends('layouts.page')

@section('title', 'User settings')

@section('content_header')
    <h1 class="fs-3 mb-0">User settings</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-lg-4">
            <!-- Profile Image -->
            <x-adminlte-card theme="primary" theme-mode="outline">
                <img class="rounded-circle img-thumbnail d-block mx-auto" width="100" height="100" src="{{ Auth::user()->adminlte_image() }}" alt="User profile picture">
                <h3 class="fs-4 text-center mt-2 mb-1">{{ Auth::user()->name }}</h3>
                <p class="text-body-secondary text-center">{{ Auth::user()->email }}</p>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item px-0">
                        <b>Timezone</b> <span class="float-end">{{ Auth::user()->timezone }}</span>
                    </li>
                    <li class="list-group-item px-0">
                        <b>Member since</b> <span class="float-end">{{ Auth::user()->created_at->format('F Y') }}</span>
                    </li>
                    <li class="list-group-item px-0">
                        <b>Machines</b> <span class="float-end">{{ Auth::user()->machines()->count() }}</span>
                    </li>
                </ul>
            </x-adminlte-card>
        </div>
        <div class="col-lg-8">
            <x-adminlte-card title="User">
                <form method="POST" action="{{ route('user.save') }}">
                    @csrf

                    <x-adminlte-select name="timezone" label="Time zone">
                        <x-adminlte-options :options="$timezones->all()" :selected="old('timezone', Auth::user()->timezone)"/>
                        <x-slot name="bottomSlot">
                            <div class="form-text">Used to display dates and times in your timezone.</div>
                        </x-slot>
                    </x-adminlte-select>

                    <x-adminlte-button type="submit" theme="primary" label="Save"/>
                </form>
            </x-adminlte-card>

            <x-adminlte-card theme="warning" theme-mode="outline" title="Notification services">
                <blockquote class="border-start border-4 ps-3">
                    <p class="mb-0">If no notification services are configured, email is used to send notifications.</p>
                </blockquote>

                <form method="POST" action="{{ route('user.save') }}">
                    @csrf

                    <h3 class="fs-4">
                        Pushover
                        @if (isset(Auth::user()->pushover_user_key))
                            <span class="badge text-bg-success">Configured</span>
                        @else
                            <span class="badge text-bg-secondary">Not configured</span>
                        @endif
                    </h3>

                    <x-adminlte-input name="pushover_user_key" label="User key" placeholder="Your user key" :value="Auth::user()->pushover_user_key" enable-old-support>
                        <x-slot name="bottomSlot">
                            <div class="form-text">Your user key can be found when logged in at <a href="https://pushover.net/" target="_blank" rel="noopener">pushover.net</a>.</div>
                        </x-slot>
                    </x-adminlte-input>

                    <x-adminlte-button type="submit" theme="primary" label="Save"/>
                </form>
            </x-adminlte-card>
        </div>
    </div>
@stop
