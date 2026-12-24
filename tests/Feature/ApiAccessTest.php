<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_and_team_member_apis_require_authentication_and_permissions(): void
    {
        $this->getJson('/api/projects')->assertUnauthorized();
        $this->getJson('/api/team-members')->assertUnauthorized();

        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/projects')->assertForbidden();
        $this->actingAs($user)->getJson('/api/team-members')->assertForbidden();
    }

    public function test_public_website_apis_are_read_only_and_return_public_data(): void
    {
        User::factory()->create([
            'name' => 'Website Team Member',
            'email' => 'team@example.test',
        ]);

        $this->getJson('/api/public/projects')
            ->assertOk()
            ->assertJsonStructure([
                'data',
                'links',
                'meta',
                'project_count',
                'client_count',
            ]);

        $this->getJson('/api/public/team-members')
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'Website Team Member',
                'email' => 'team@example.test',
            ])
            ->assertJsonMissingPath('data.0.password');
    }

    public function test_authorized_api_tokens_can_access_permitted_projects(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $projectUser = User::factory()->create();
        $projectUser->givePermissionTo('projects-list');
        $projectToken = $projectUser->createToken('project-api')->plainTextToken;

        $this->withToken($projectToken)
            ->getJson('/api/projects')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 6);
    }

    public function test_team_member_api_paginates_for_users_with_the_required_permission(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $teamUser = User::factory()->create();
        $teamUser->givePermissionTo('users-list');
        User::factory()->count(26)->create();
        $teamToken = $teamUser->createToken('team-api')->plainTextToken;

        $this->withToken($teamToken)
            ->getJson('/api/team-members')
            ->assertOk()
            ->assertJsonCount(25, 'data')
            ->assertJsonPath('meta.per_page', 25);
    }
}
