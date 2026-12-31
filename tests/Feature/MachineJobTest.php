<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Tests\TestCase;

class MachineJobTest extends TestCase
{
    public function test_a_running_job_can_be_viewed(): void
    {
        $user = $this->createUser();
        $job = $this->createJob($this->createMachine($user, ['name' => 'Running machine']), [1800, 1200]);

        $this->actingAs($user)
            ->get('/machine_jobs/'.$job->id)
            ->assertOk()
            ->assertSeeInOrder(['Job #'.$job->id, 'Running machine', '0h 20m', 'Duration: 0h 30m', 'Job states'])
            ->assertSee('<td>1200</td>', false)
            ->assertSee('<td>1800</td>', false)
            ->assertDontSee('pagination');
    }

    public function test_a_completed_job_can_be_viewed(): void
    {
        $user = $this->createUser();
        $job = $this->createJob($this->createMachine($user), [45, 0], true);

        $this->actingAs($user)
            ->get('/machine_jobs/'.$job->id)
            ->assertOk()
            ->assertSeeInOrder(['Completed', 'Duration: 0m 45s']);
    }

    public function test_the_states_are_split_in_pages_of_fifteen(): void
    {
        $user = $this->createUser();
        // Twenty states, from 2000 down to 100 seconds. The newest is shown first.
        $job = $this->createJob($this->createMachine($user), range(2000, 100, 100));

        $firstPage = $this->actingAs($user)->get('/machine_jobs/'.$job->id)->assertOk();
        $firstPage
            ->assertSee('<td>100</td>', false)
            ->assertSee('<td>1500</td>', false)
            ->assertDontSee('<td>1600</td>', false)
            ->assertSee('pagination')
            ->assertSee('/machine_jobs/'.$job->id.'?page=2');
        $this->assertSame(15, substr_count($firstPage->getContent(), '<td>') / 3);

        $secondPage = $this->get('/machine_jobs/'.$job->id.'?page=2')->assertOk();
        $secondPage
            ->assertSee('<td>1600</td>', false)
            ->assertSee('<td>2000</td>', false)
            ->assertDontSee('<td>1500</td>', false);
        $this->assertSame(5, substr_count($secondPage->getContent(), '<td>') / 3);
    }

    public function test_times_are_shown_in_the_timezone_of_the_user(): void
    {
        $user = $this->createUser(['timezone' => 'Europe/Amsterdam']);
        $job = $this->createJob($this->createMachine($user), [1800], false, Carbon::parse('2026-01-15 12:00:00'));

        $this->actingAs($user)
            ->get('/machine_jobs/'.$job->id)
            ->assertOk()
            ->assertSee('Created 13:00 15-01-2026')
            ->assertSeeInOrder(['Started', '13:00', 'Estimated finish time', '13:30', '13:00:00']);
    }

    public function test_an_unknown_job_is_not_found(): void
    {
        $this->actingAs($this->createUser())->get('/machine_jobs/999')->assertNotFound();
    }
}
