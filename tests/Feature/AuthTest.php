<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
{
    #[DataProvider('protectedPages')]
    public function test_a_guest_is_sent_to_the_login_page(string $uri): void
    {
        $this->get($uri)->assertRedirect(route('login'));
    }

    public static function protectedPages(): array
    {
        return [
            'overview' => ['/'],
            'machines' => ['/machines'],
            'new machine' => ['/machines/create'],
            'machine' => ['/machines/1'],
            'job' => ['/machine_jobs/1'],
            'settings' => ['/user'],
        ];
    }

    #[DataProvider('guestPages')]
    public function test_the_guest_pages_load_with_the_own_additions(string $uri, string $text): void
    {
        $response = $this->get($uri);

        $response
            ->assertOk()
            ->assertSee($text)
            ->assertSee('css/style.css')
            ->assertSee('favicon-32x32.png')
            ->assertSee('format-detection')
            ->assertSee('Bruno Nascimento')
            ->assertDontSee('membership');

        // The photo credit used to be printed in front of the document.
        $this->assertStringStartsWith('<!DOCTYPE html>', ltrim($response->getContent()));
    }

    public static function guestPages(): array
    {
        return [
            'login' => ['/login', 'Register a new account'],
            'register' => ['/register', 'I already have an account'],
            'forgot password' => ['/password/reset', 'Send Password Reset Link'],
            'new password' => ['/password/reset/some-token', 'Reset Password'],
        ];
    }

    public function test_logging_in_leads_to_the_machine_overview(): void
    {
        $user = $this->createUser();

        $this->post('/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->get('/')->assertOk()->assertSee('Add new machine');
    }

    public function test_a_wrong_password_is_rejected_with_a_message(): void
    {
        $user = $this->createUser();

        $this->followingRedirects()
            ->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertOk()
            ->assertSee('These credentials do not match our records.');

        $this->assertGuest();
    }

    public function test_a_logged_in_user_skips_the_login_page(): void
    {
        $this->actingAs($this->createUser())->get('/login')->assertRedirect('/');
    }

    public function test_logging_out(): void
    {
        $this->actingAs($this->createUser())->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_registering_creates_an_account_and_logs_in(): void
    {
        $this->post('/register', [
            'name' => 'New user',
            'email' => 'new@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs(User::where('email', 'new@example.com')->firstOrFail());
    }

    public function test_a_password_reset_link_is_emailed(): void
    {
        $user = $this->createUser();

        $this->post('/password/email', ['email' => $user->email])->assertSessionHasNoErrors();

        $mail = $this->sentMails()->sole();
        $this->assertSame($user->email, $mail->getTo()[0]->getAddress());
        $this->assertNotEmpty($mail->getSubject());
        $this->assertStringContainsString(url('/password/reset/'), $mail->getHtmlBody());
    }

    public function test_a_password_can_be_reset_with_the_emailed_token(): void
    {
        Notification::fake();
        $user = $this->createUser();

        $this->post('/password/email', ['email' => $user->email])->assertSessionHasNoErrors();

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->get('/password/reset/'.$token)->assertOk();

        $this->post('/password/reset', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ])->assertRedirect('/');

        $this->assertTrue(Hash::check('new-secret-password', $user->fresh()->password));
        $this->assertAuthenticatedAs($user);
    }
}
