<?php

namespace Tests\Feature;

use Tests\TestCase;

class RegistrationDisabledTest extends TestCase
{
    /**
     * Start the application with REGISTRATION_ENABLED=false.
     *
     * The register routes are added while the application starts, so the setting has to be there before that.
     */
    public function createApplication()
    {
        $original = $_SERVER['REGISTRATION_ENABLED'] ?? null;
        $_SERVER['REGISTRATION_ENABLED'] = 'false';

        try {
            return parent::createApplication();
        } finally {
            if ($original === null) {
                unset($_SERVER['REGISTRATION_ENABLED']);
            } else {
                $_SERVER['REGISTRATION_ENABLED'] = $original;
            }
        }
    }

    public function test_the_login_page_has_no_link_to_register(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('I forgot my password')
            ->assertDontSee('Register a new account');
    }

    public function test_the_register_page_does_not_exist(): void
    {
        $this->get('/register')->assertNotFound();

        $this->post('/register', [
            'name' => 'New user',
            'email' => 'new@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertNotFound();

        $this->assertDatabaseCount('users', 0);
    }
}
