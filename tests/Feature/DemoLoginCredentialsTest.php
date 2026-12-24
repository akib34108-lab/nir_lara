<?php

namespace Tests\Feature;

use Tests\TestCase;

class DemoLoginCredentialsTest extends TestCase
{
    public function test_login_page_displays_the_demo_credentials_dialog(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Try Demo Account')
            ->assertSee('Demo Account Credentials')
            ->assertSee('admin@example.com')
            ->assertSee('admin1234')
            ->assertSee('showModal()', false);
    }
}
