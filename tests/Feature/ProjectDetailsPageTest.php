<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\ProjectMilestone;
use App\Models\ProjectProgress;
use App\Models\Projects;
use App\Models\Sites;
use App\Models\SiteWorker;
use App\Models\User;
use App\Models\WorkerAssignment;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectDetailsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_project_list_links_to_a_scoped_details_page_with_available_related_data(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Super Admin');
        $project = $this->createProject($user, 'PR-DETAILS-01', 'Project Details Test');
        $otherProject = $this->createProject($user, 'PR-DETAILS-02', 'Unrelated Project');
        $site = Sites::create([
            'project_code' => 'SITE-DETAILS-01',
            'project_name' => 'Project Details Site',
            'project_status' => 2,
            'address' => 'Site Road',
            'city' => 'Dhaka',
            'district' => 'Dhaka',
            'country' => 'Bangladesh',
            'land_area' => 10,
            'land_area_unit' => 1,
        ]);
        $worker = SiteWorker::create([
            'worker_code' => 'WORK-DETAILS-01',
            'name' => 'Assigned Site Worker',
            'phone' => '0123456789',
            'status' => 'active',
        ]);
        WorkerAssignment::create([
            'site_worker_id' => $worker->id,
            'project_id' => $project->id,
            'site_id' => $site->id,
            'assignment_role' => 'Site Foreman',
            'starts_on' => '2026-01-10',
        ]);
        ProjectMilestone::create([
            'project_id' => $project->id,
            'milestone_name' => 'Foundation Work',
            'percentage' => 35,
            'status' => 'in_progress',
        ]);
        $progress = ProjectProgress::create([
            'project_id' => $project->id,
            'progress_date' => '2026-02-01',
            'progress_percentage' => 40,
            'remarks' => 'Foundation work is underway.',
        ]);
        ActivityLog::create([
            'causer_id' => $user->id,
            'causer_name' => $user->name,
            'event' => 'updated',
            'subject_type' => ProjectProgress::class,
            'subject_id' => (string) $progress->id,
            'summary' => 'Project progress updated',
            'changed_fields' => ['progress_percentage'],
            'created_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee(route('projects.show', $project), false)
            ->assertSee($project->project_name);

        $this->actingAs($user)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee($project->project_name)
            ->assertSee($project->project_code)
            ->assertSee($project->client->name)
            ->assertSee($user->name)
            ->assertSee('Active')
            ->assertSee('৳ 125,000.00')
            ->assertSee('Foundation Work')
            ->assertSee('35%')
            ->assertSee('Project Details Site')
            ->assertSee('SITE-DETAILS-01')
            ->assertSee('Assigned Site Worker')
            ->assertSee('Project progress updated')
            ->assertSee('Foundation work is underway.')
            ->assertSee(route('projects.index'), false)
            ->assertSee(route('projects.edit', $project), false)
            ->assertDontSee($otherProject->project_name);
    }

    public function test_project_details_respect_view_and_edit_permissions_and_return_404_for_missing_projects(): void
    {
        $clientUser = User::factory()->create();
        $clientUser->assignRole('Client');
        $project = $this->createProject($clientUser, 'PR-DETAILS-03', 'Permission Test Project');

        $this->actingAs($clientUser)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertDontSee(route('projects.edit', $project), false);

        $this->actingAs($clientUser)
            ->get(route('projects.show', 999999))
            ->assertNotFound();

        $userWithoutProjectAccess = User::factory()->create();

        $this->actingAs($userWithoutProjectAccess)
            ->get(route('projects.show', $project))
            ->assertForbidden();
    }

    private function createProject(User $manager, string $code, string $name): Projects
    {
        $client = Client::create([
            'name' => 'Client '.$code,
            'phone' => '0123456789',
            'email' => strtolower($code).'@example.test',
        ]);

        return Projects::create([
            'client_id' => $client->id,
            'project_manager_id' => $manager->id,
            'project_code' => $code,
            'project_name' => $name,
            'description' => 'Details for '.$name,
            'site_address' => 'Project Road',
            'city' => 'Dhaka',
            'start_date' => '2026-01-01',
            'expected_end_date' => '2027-01-01',
            'estimated_budget' => 125000,
            'status' => 3,
            'progress' => 40,
        ]);
    }
}
