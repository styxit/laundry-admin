<?php

namespace Tests\Feature;

use App\Machine;
use App\MachineState;
use App\Notifications\JobFinished;
use App\User;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use NotificationChannels\Pushover\Pushover;
use NotificationChannels\Pushover\PushoverChannel;
use Tests\TestCase;

class MachineStateApiTest extends TestCase
{
    private User $user;

    private Machine $machine;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->createUser();
        $this->machine = $this->createMachine($this->user);
    }

    /**
     * Push a remaining time the way a machine does.
     */
    private function push($secondsRemaining, ?string $token = null): TestResponse
    {
        return $this->post(
            '/api/machines/'.$this->machine->id.'/machine_states',
            ['seconds_remaining' => $secondsRemaining],
            ['MachineToken' => $token ?? $this->machine->token]
        );
    }

    public function test_a_push_without_the_token_of_the_machine_is_refused(): void
    {
        $otherMachine = $this->createMachine($this->user);

        $this->push(240, 'wrong-token')->assertUnauthorized();
        $this->push(240, $otherMachine->token)->assertUnauthorized();
        $this->post('/api/machines/'.$this->machine->id.'/machine_states', ['seconds_remaining' => 240])->assertUnauthorized();

        $this->assertSame(0, MachineState::count());
    }

    public function test_the_first_push_starts_a_job(): void
    {
        $response = $this->push(240)->assertOk();

        $job = $this->machine->jobs()->sole();
        $state = $job->states()->sole();
        $response->assertContent((string) $state->id);
        $this->assertSame(240, (int) $job->duration);
        $this->assertFalse((bool) $job->completed);
        $this->assertSame(240, (int) $state->seconds_remaining);
        $this->assertSame($this->machine->id, (int) $state->machine_id);
    }

    public function test_a_json_push_as_in_the_readme_is_accepted(): void
    {
        $this->postJson(
            '/api/machines/'.$this->machine->id.'/machine_states',
            ['seconds_remaining' => 240],
            ['MachineToken' => $this->machine->token]
        )->assertOk();

        $this->assertSame(240, (int) $this->machine->jobs()->sole()->duration);
    }

    public function test_following_pushes_belong_to_the_running_job(): void
    {
        $this->push(240)->assertOk();
        $this->travel(2)->minutes();
        $this->push(120)->assertOk();

        $job = $this->machine->jobs()->sole();
        $this->assertSame(240, (int) $job->duration);
        $this->assertSame([120, 240], $job->states->pluck('seconds_remaining')->map(fn ($seconds) => (int) $seconds)->all());
    }

    public function test_a_remaining_time_of_zero_completes_the_job_and_notifies_the_owner(): void
    {
        Notification::fake();

        $this->push(240)->assertOk();
        $this->travel(4)->minutes();
        Notification::assertNothingSent();

        $this->push(0)->assertOk();

        $job = $this->machine->jobs()->sole();
        $this->assertTrue((bool) $job->completed);
        $this->assertCount(2, $job->states);
        Notification::assertSentTo($this->user, JobFinished::class);
        Notification::assertCount(1);

        // The next push starts a new job.
        $this->travel(1)->hours();
        $this->push(600)->assertOk();
        $this->assertSame(2, $this->machine->jobs()->count());
    }

    public function test_a_remaining_time_of_zero_without_a_running_job_is_ignored(): void
    {
        Notification::fake();

        $this->push(0)->assertOk();

        $this->assertSame(0, MachineState::count());
        $this->assertSame(0, $this->machine->jobs()->count());
        Notification::assertNothingSent();
    }

    public function test_an_invalid_remaining_time_is_rejected(): void
    {
        foreach (['', 'soon', 65536] as $invalid) {
            $this->postJson(
                '/api/machines/'.$this->machine->id.'/machine_states',
                ['seconds_remaining' => $invalid],
                ['MachineToken' => $this->machine->token]
            )->assertUnprocessable()->assertJsonValidationErrors('seconds_remaining');
        }

        $this->assertSame(0, MachineState::count());
    }

    public function test_the_owner_gets_an_email_when_no_pushover_key_is_set(): void
    {
        $this->push(240)->assertOk();
        $this->travel(4)->minutes();
        $this->push(0)->assertOk();

        $job = $this->machine->jobs()->sole();
        $mail = $this->sentMails()->sole();
        $this->assertSame($this->user->email, $mail->getTo()[0]->getAddress());
        $this->assertSame('Laundry is done', $mail->getSubject());
        $this->assertStringContainsString('Your laundry job has finished. It took 0h 04m.', $mail->getHtmlBody());
        $this->assertStringContainsString(route('machine_job.show', [$job->id]), $mail->getHtmlBody());
    }

    public function test_the_owner_gets_a_pushover_message_when_a_key_is_set(): void
    {
        $userKey = str_repeat('u', 30);
        $this->user->forceFill(['pushover_user_key' => $userKey])->save();

        // Catch the request to Pushover, nothing leaves the machine.
        $requests = [];
        $handler = HandlerStack::create(new MockHandler([new Response(200, [], '{"status":1}')]));
        $handler->push(Middleware::history($requests));
        $this->app->when(PushoverChannel::class)->needs(Pushover::class)->give(function () use ($handler) {
            return new Pushover(new Client(['handler' => $handler]), 'the-application-token');
        });

        $this->push(240)->assertOk();
        $this->travel(4)->minutes();
        $this->push(0)->assertOk();

        $this->assertCount(1, $requests);
        $this->assertSame('https://api.pushover.net/1/messages.json', (string) $requests[0]['request']->getUri());
        $body = (string) $requests[0]['request']->getBody();
        $this->assertStringContainsString($userKey, $body);
        $this->assertStringContainsString('the-application-token', $body);
        $this->assertStringContainsString('Laundry is done', $body);
        $this->assertStringContainsString('Your laundry job has finished. It took 0h 04m.', $body);
        $this->assertStringContainsString(route('machine_job.show', [$this->machine->jobs()->sole()->id]), $body);
        $this->assertCount(0, $this->sentMails());
    }
}
