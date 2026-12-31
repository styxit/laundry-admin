<?php

namespace Tests\Feature;

use App\Machine;
use Tests\TestCase;

class MachineTest extends TestCase
{
    public function test_the_overview_loads_without_machines(): void
    {
        $this->actingAs($this->createUser())
            ->get('/machines')
            ->assertOk()
            ->assertSee('Add new machine')
            ->assertSee('css/style.css')
            ->assertSee('format-detection')
            ->assertDontSee('Latest job');
    }

    public function test_the_overview_shows_the_own_machines_with_their_latest_job(): void
    {
        $user = $this->createUser(['name' => 'Jane Laundry']);
        $this->createMachine($user, ['name' => 'Idle machine']);
        $running = $this->createJob($this->createMachine($user, ['name' => 'Running machine']), [1800, 1200]);
        $completed = $this->createJob($this->createMachine($user, ['name' => 'Finished machine']), [600, 0], true);
        $this->createMachine($this->createUser(), ['name' => 'Machine of someone else']);

        foreach (['/', '/machines'] as $uri) {
            $this->actingAs($user)
                ->get($uri)
                ->assertOk()
                ->assertSeeInOrder(['Idle machine', 'Running machine', 'Job # '.$running->id, '0h 20m', 'Duration: 0h 30m'])
                ->assertSeeInOrder(['Finished machine', 'Job # '.$completed->id, 'Completed', 'Duration: 0h 10m'])
                ->assertDontSee('Machine of someone else')
                // The user menu.
                ->assertSee('Jane Laundry')
                ->assertSee('Member since '.$user->created_at->format('F Y'))
                ->assertSee('gravatar.com/avatar/'.md5($user->email));
        }
    }

    public function test_a_machine_can_be_created(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)->get('/machines/create')->assertOk()->assertSee('Create a new machine');

        $response = $this->post('/machines', ['name' => 'New machine', 'brand' => 'Bosch', 'model' => 'Serie 6']);

        $machine = Machine::where('name', 'New machine')->firstOrFail();
        $response->assertRedirect(route('machines.show', [$machine->id]));
        $this->assertSame($user->id, (int) $machine->user_id);
        $this->assertSame(32, strlen($machine->token));
    }

    public function test_an_incomplete_machine_shows_the_validation_errors(): void
    {
        $this->actingAs($this->createUser())
            ->followingRedirects()
            ->from('/machines/create')
            ->post('/machines', ['name' => '', 'brand' => '', 'model' => 'Serie 6'])
            ->assertOk()
            ->assertSee('The name field is required.')
            ->assertSee('The brand field is required.')
            ->assertSee('is-invalid')
            // The values that were filled in are kept.
            ->assertSee('value="Serie 6"', false);

        $this->assertSame(0, Machine::count());
    }

    public function test_a_machine_without_jobs_or_states_can_be_viewed(): void
    {
        $user = $this->createUser();
        $machine = $this->createMachine($user);

        $this->actingAs($user)
            ->get('/machines/'.$machine->id)
            ->assertOk()
            ->assertSee($machine->token)
            ->assertSee('There are no jobs for this machine.')
            ->assertSee('This machine has not yet received any state updates.');
    }

    public function test_a_machine_shows_its_jobs_and_states(): void
    {
        $user = $this->createUser();
        $machine = $this->createMachine($user);
        $completed = $this->createJob($machine, [600, 0], true, now()->subDay());
        $running = $this->createJob($machine, [1800, 1200]);

        $this->actingAs($user)
            ->get('/machines/'.$machine->id)
            ->assertOk()
            ->assertSeeInOrder(['Latest job', '0h 20m', 'Duration: 0h 30m'])
            ->assertSeeInOrder(['Jobs', 'Running', 'Completed', 'States'])
            ->assertSee(route('machine_job.show', [$running->id]))
            ->assertSee(route('machine_job.show', [$completed->id]))
            ->assertDontSee('There are no jobs for this machine.');
    }

    public function test_the_machine_of_someone_else_is_forbidden(): void
    {
        $machine = $this->createMachine($this->createUser());

        $this->actingAs($this->createUser())->get('/machines/'.$machine->id)->assertForbidden();
    }
}
