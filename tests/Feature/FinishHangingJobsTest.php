<?php

namespace Tests\Feature;

use App\Jobs\FinishHangingJobs;
use Tests\TestCase;

class FinishHangingJobsTest extends TestCase
{
    public function test_the_command_completes_jobs_that_run_longer_than_the_given_hours(): void
    {
        $machine = $this->createMachine($this->createUser());
        $hanging = $this->createJob($machine, [1800], false, now()->subHours(25));
        $running = $this->createJob($machine, [1800], false, now()->subHours(23));

        $this->artisan('jobs:finish', ['--hours' => 48])->assertSuccessful();
        $this->assertFalse((bool) $hanging->fresh()->completed);

        $this->artisan('jobs:finish', ['--hours' => 24])->assertSuccessful();
        $this->assertTrue((bool) $hanging->fresh()->completed);
        $this->assertFalse((bool) $running->fresh()->completed);
    }

    public function test_the_command_uses_a_day_by_default(): void
    {
        $machine = $this->createMachine($this->createUser());
        $hanging = $this->createJob($machine, [1800], false, now()->subHours(25));
        $running = $this->createJob($machine, [1800], false, now()->subHours(23));

        $this->artisan('jobs:finish')->assertSuccessful();

        $this->assertTrue((bool) $hanging->fresh()->completed);
        $this->assertFalse((bool) $running->fresh()->completed);
    }

    public function test_the_scheduled_job_completes_jobs_after_twelve_hours(): void
    {
        $machine = $this->createMachine($this->createUser());
        $hanging = $this->createJob($machine, [1800], false, now()->subHours(13));
        $running = $this->createJob($machine, [1800], false, now()->subHours(11));

        // The scheduler makes the job the same way, without arguments.
        dispatch($this->app->make(FinishHangingJobs::class));

        $this->assertTrue((bool) $hanging->fresh()->completed);
        $this->assertFalse((bool) $running->fresh()->completed);
    }
}
