<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Projects;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_search_returns_matches_only_from_accessible_modules(): void
    {
        $user = User::factory()->create();
        $projectPermission = Permission::create([
            'name' => 'projects-list',
            'guard_name' => 'web',
        ]);
        $clientPermission = Permission::create([
            'name' => 'clients-list',
            'guard_name' => 'web',
        ]);
        $user->givePermissionTo($projectPermission);

        $client = Client::create([
            'client_code' => 'CL-SEARCH-01',
            'name' => 'Global Search Client',
            'phone' => '0123456789',
        ]);
        Projects::create([
            'client_id' => $client->id,
            'project_code' => 'PR-SEARCH-01',
            'project_name' => 'Global Search Project',
            'site_address' => 'Search Road',
            'city' => 'Dhaka',
            'start_date' => '2026-01-01',
            'expected_end_date' => '2027-01-01',
            'estimated_budget' => '100000.00',
            'status' => 3,
            'progress' => 25,
        ]);

        $response = $this->actingAs($user)
            ->get(route('global-search.index', ['q' => 'Global Search']));

        $response->assertOk()
            ->assertSee('Global Search Project')
            ->assertDontSee('Global Search Client')
            ->assertSee('name="q"', false)
            ->assertSee('action="'.route('global-search.index').'"', false);

        $user->givePermissionTo($clientPermission);

        $this->get(route('global-search.index', ['q' => 'Global Search']))
            ->assertOk()
            ->assertSee('Global Search Project')
            ->assertSee('Global Search Client');
    }

    public function test_global_search_requires_authentication(): void
    {
        $this->get(route('global-search.index', ['q' => 'test']))
            ->assertRedirect(route('login'));
    }
}
