<?php

namespace Tests\Feature;

use Tests\TestCase;

class UserSettingsTest extends TestCase
{
    public function test_the_settings_page_loads(): void
    {
        $user = $this->createUser(['name' => 'Jane Laundry']);
        $this->createMachine($user);

        $this->actingAs($user)
            ->get('/user')
            ->assertOk()
            ->assertSee('User settings')
            ->assertSee($user->email)
            ->assertSee('gravatar.com/avatar/'.md5($user->email))
            ->assertSee('Not configured')
            // The button in the user menu is named after the page it opens.
            ->assertSeeInOrder(['user-footer', route('user.view'), 'Settings', 'Log Out']);
    }

    public function test_the_timezone_can_be_changed(): void
    {
        $user = $this->createUser();
        $this->assertSame('UTC', $user->timezone);

        $this->actingAs($user)
            ->post('/user', ['timezone' => 'Europe/Amsterdam'])
            ->assertRedirect(route('user.view'));

        $this->assertSame('Europe/Amsterdam', $user->fresh()->timezone);

        // A new request loads the user again, as the browser does after the redirect.
        $response = $this->actingAs($user->fresh())
            ->get('/user')
            ->assertOk()
            ->assertSee('Settings saved.');

        $this->assertMatchesRegularExpression('~<option value="Europe/Amsterdam"\s+selected~', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('~<option value="UTC"\s+selected~', $response->getContent());
    }

    public function test_the_pushover_key_can_be_saved(): void
    {
        $user = $this->createUser();
        $key = str_repeat('k', 30);

        $this->actingAs($user)
            ->post('/user', ['pushover_user_key' => $key])
            ->assertRedirect(route('user.view'));

        $this->assertSame($key, $user->fresh()->pushover_user_key);

        // A new request loads the user again, as the browser does after the redirect.
        $this->actingAs($user->fresh())
            ->get('/user')
            ->assertOk()
            ->assertSee('Settings saved.')
            ->assertSee('Configured')
            ->assertDontSee('Not configured')
            ->assertSee('value="'.$key.'"', false);
    }
}
