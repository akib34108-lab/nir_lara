<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardLogoNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_logo_links_return_to_the_active_management_dashboard(): void
    {
        $user = User::factory()->create();
        $dashboardRoutes = [
            'shareholder' => route('shareholder'),
            'project_manager' => route('projects'),
            'system' => route('system'),
        ];

        foreach ($dashboardRoutes as $context => $dashboardRoute) {
            $response = $this->withSession(['dashboard_context' => $context])
                ->actingAs($user)
                ->get(route('notifications.index'));

            $response->assertOk()
                ->assertSee('class="navbar-brand brand-logo mr-5" href="'.$dashboardRoute.'"', false)
                ->assertSee('class="navbar-brand brand-logo-mini" href="'.$dashboardRoute.'"', false);
        }
    }
}
