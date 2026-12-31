<?php

namespace Tests\Feature;

use Tests\TestCase;

class HorizonTest extends TestCase
{
    public function test_a_guest_cannot_open_the_horizon_dashboard(): void
    {
        $this->get('/horizon')->assertForbidden();
    }

    public function test_a_logged_in_user_can_open_the_horizon_dashboard(): void
    {
        $this->actingAs($this->createUser())->get('/horizon')->assertOk()->assertSee('Horizon');
    }
}
