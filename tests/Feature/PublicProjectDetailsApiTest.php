<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ProjectMilestone;
use App\Models\Projects;
use App\Models\Sites;
use App\Models\SiteWorker;
use App\Models\User;
use App\Models\WorkerAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicProjectDetailsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_project_details_include_only_the_selected_projects_public_fields(): void
    {
        $manager = User::factory()->create([
            'name' => 'Internal Manager Name',
            'email' => 'manager-private@example.test',
        ]);
        $client = Client::create([
            'name' => 'Private Client Name',
            'company_name' => 'Public Client Company',
            'email' => 'client-private@example.test',
            'phone' => '0123456789',
        ]);
        $project = $this->createProject($client, $manager, 'PR-PUBLIC-01', 'Public Project');
        $otherClient = Client::create([
            'name' => 'Other Private Client',
            'phone' => '0123456780',
        ]);
        $otherProject = $this->createProject($otherClient, $manager, 'PR-PUBLIC-02', 'Other Project');

        ProjectMilestone::create([
            'project_id' => $project->id,
            'milestone_name' => 'Foundation Work',
            'percentage' => 25,
            'status' => 'in_progress',
            'completed_date' => '2026-02-01',
        ]);
        $site = $this->createSite('SITE-PUBLIC-01', 'Public Project Site');
        $worker = SiteWorker::create([
            'worker_code' => 'WORK-PUBLIC-01',
            'name' => 'Internal Worker Name',
            'phone' => '0199999999',
            'status' => 'active',
        ]);
        WorkerAssignment::create([
            'site_worker_id' => $worker->id,
            'project_id' => $project->id,
            'site_id' => $site->id,
            'assignment_role' => 'Foreman',
            'starts_on' => '2026-01-10',
        ]);
        $otherSite = $this->createSite('SITE-PUBLIC-02', 'Unrelated Project Site');
        WorkerAssignment::create([
            'site_worker_id' => $worker->id,
            'project_id' => $otherProject->id,
            'site_id' => $otherSite->id,
            'assignment_role' => 'Foreman',
            'starts_on' => '2026-01-10',
        ]);

        $response = $this->getJson('/api/public/projects/'.$project->id)
            ->assertOk()
            ->assertJsonPath('data.id', $project->id)
            ->assertJsonPath('data.project_name', 'Public Project')
            ->assertJsonPath('data.project_code', 'PR-PUBLIC-01')
            ->assertJsonPath('data.project_manager_name', 'Internal Manager Name')
            ->assertJsonPath('data.client_name', 'Public Client Company')
            ->assertJsonPath('data.status', 'Active')
            ->assertJsonPath('data.progress', 35)
            ->assertJsonPath('data.milestones.0.name', 'Foundation Work')
            ->assertJsonPath('data.milestones.0.completed_date', '2026-02-01')
            ->assertJsonPath('data.milestones.0.status', 'In progress')
            ->assertJsonPath('data.sites.0.name', 'Public Project Site')
            ->assertJsonPath('data.sites.0.code', 'SITE-PUBLIC-01')
            ->assertJsonPath('data.sites.0.status', 'Active')
            ->assertJsonMissingPath('data.estimated_budget')
            ->assertJsonMissingPath('data.client.email')
            ->assertJsonMissingPath('data.project_manager.email');

        $response->assertDontSee('Other Project')
            ->assertDontSee('Unrelated Project Site')
            ->assertDontSee('Private Client Name')
            ->assertDontSee('manager-private@example.test')
            ->assertDontSee('client-private@example.test')
            ->assertDontSee('0199999999');
    }

    public function test_missing_public_project_details_return_json_404(): void
    {
        $this->getJson('/api/public/projects/999999')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    private function createProject(Client $client, User $manager, string $code, string $name): Projects
    {
        return Projects::create([
            'client_id' => $client->id,
            'project_manager_id' => $manager->id,
            'project_code' => $code,
            'project_name' => $name,
            'description' => 'Public description for '.$name,
            'site_address' => 'Public Road',
            'city' => 'Dhaka',
            'start_date' => '2026-01-01',
            'expected_end_date' => '2027-01-01',
            'estimated_budget' => 500000,
            'status' => 3,
            'progress' => 35,
        ]);
    }

    private function createSite(string $code, string $name): Sites
    {
        return Sites::create([
            'project_code' => $code,
            'project_name' => $name,
            'project_status' => 2,
            'address' => 'Public Site Road',
            'city' => 'Dhaka',
            'district' => 'Dhaka',
            'country' => 'Bangladesh',
            'land_area' => 10,
            'land_area_unit' => 1,
        ]);
    }
}
