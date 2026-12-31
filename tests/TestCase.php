<?php

namespace Tests;

use App\Machine;
use App\MachineJob;
use App\MachineState;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication, RefreshDatabase;

    /**
     * The password of every user made with createUser().
     */
    protected const PASSWORD = 'secret-password';

    protected function createUser(array $attributes = []): User
    {
        $user = new User();
        $user->forceFill($attributes + [
            'name' => 'Test user',
            'email' => 'user'.(User::count() + 1).'@example.com',
            'password' => Hash::make(static::PASSWORD),
        ])->save();

        // Reload, to get the database defaults such as the timezone.
        return $user->fresh();
    }

    protected function createMachine(User $user, array $attributes = []): Machine
    {
        $machine = new Machine();
        $machine->forceFill($attributes + [
            'name' => 'Washing machine',
            'brand' => 'Miele',
            'model' => 'W1',
            'token' => Str::random(32),
            'user_id' => $user->id,
        ])->save();

        return $machine;
    }

    /**
     * Create a job with one state per given number of remaining seconds, a minute apart and oldest first.
     */
    protected function createJob(Machine $machine, array $secondsRemaining, bool $completed = false, ?Carbon $startedAt = null): MachineJob
    {
        $startedAt = $startedAt ?: Carbon::now()->subHour();

        $job = new MachineJob();
        $job->forceFill([
            'machine_id' => $machine->id,
            'duration' => $secondsRemaining[0],
            'completed' => $completed,
            'created_at' => $startedAt,
        ])->save();

        foreach (array_values($secondsRemaining) as $minute => $seconds) {
            $state = new MachineState();
            $state->forceFill([
                'machine_id' => $machine->id,
                'machine_job_id' => $job->id,
                'seconds_remaining' => $seconds,
                'created_at' => $startedAt->copy()->addMinutes($minute),
            ])->save();
        }

        return $job;
    }

    /**
     * The emails sent during this test.
     *
     * @return \Illuminate\Support\Collection<int, \Symfony\Component\Mime\Email>
     */
    protected function sentMails(): Collection
    {
        return $this->app->make('mailer')->getSymfonyTransport()->messages()->map->getOriginalMessage();
    }
}
