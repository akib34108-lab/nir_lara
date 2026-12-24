<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Projects;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ConstructionDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_live_project_counts_budget_and_progress(): void
    {
        $user = User::factory()->create(['name' => 'Project Manager']);
        $categoryPermission = Permission::create([
            'name' => 'category-list',
            'guard_name' => 'web',
        ]);
        $projectListPermission = Permission::create([
            'name' => 'projects-list',
            'guard_name' => 'web',
        ]);
        $user->givePermissionTo([$categoryPermission, $projectListPermission]);
        $client = Client::create([
            'name' => 'Dashboard Client',
            'phone' => '0123456789',
        ]);
        Projects::create([
            'client_id' => $client->id,
            'project_manager_id' => $user->id,
            'project_code' => 'PR-DASH-01',
            'project_name' => 'Dashboard Construction',
            'site_address' => 'Test Road',
            'city' => 'Dhaka',
            'start_date' => '2026-01-01',
            'expected_end_date' => '2027-01-01',
            'estimated_budget' => '250000.00',
            'status' => 3,
            'progress' => 42,
        ]);

        $this->actingAs($user)
            ->get(route('projects'))
            ->assertOk()
            ->assertSee('Dashboard Construction')
            ->assertSee('Project Manager')
            ->assertSee('250,000.00')
            ->assertSee('42%')
            ->assertSee('Active Projects')
            ->assertSee('Active Clients')
            ->assertSee('id="right-sidebar"', false)
            ->assertSee('data-tooltip="Material Category"', false);
    }
}
