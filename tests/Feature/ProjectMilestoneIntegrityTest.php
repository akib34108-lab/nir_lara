<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Milestone;
use App\Models\ProjectMilestone;
use App\Models\ProjectProgress;
use App\Models\Projects;
use App\Models\SiteMilestone;
use App\Models\SiteProgress;
use App\Models\Sites;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectMilestoneIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_completed_project_milestone_recalculates_progress_and_history(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $actor = User::factory()->create();
        $actor->assignRole('Super Admin');
        $manager = User::factory()->create();
        $project = $this->createProject($manager, 70);
        $milestone = ProjectMilestone::create([
            'project_id' => $project->id,
            'milestone_name' => 'Foundation',
            'percentage' => 70,
            'status' => 'completed',
        ]);
        ProjectProgress::create([
            'project_id' => $project->id,
            'progress_date' => now()->toDateString(),
            'progress_percentage' => 70,
            'remarks' => 'Before deletion',
        ]);

        $this->actingAs($actor)
            ->delete(route('projects.milestones.destroy', [$project->id, $milestone->id]))
            ->assertRedirect(route('projects.show', $project->id));

        $this->assertSame(0, (int) $project->fresh()->progress);
        $this->assertDatabaseHas('project_progress', [
            'project_id' => $project->id,
            'progress_percentage' => 0,
            'remarks' => 'Progress recalculated after milestone deletion: Foundation',
        ]);
        $this->assertSame(
            'Project progress updated',
            $manager->notifications()->sole()->data['title']
        );
    }

    public function test_repeating_a_project_milestone_status_does_not_duplicate_progress_history(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');
        $project = $this->createProject($user, 70);
        $milestone = ProjectMilestone::create([
            'project_id' => $project->id,
            'milestone_name' => 'Foundation',
            'percentage' => 70,
            'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->put(route('projects.milestones.update', [$project->id, $milestone->id]), [
                'status' => 'completed',
            ])
            ->assertRedirect(route('projects.index'));

        $this->assertSame(0, ProjectProgress::where('project_id', $project->id)->count());
    }

    public function test_repeating_a_site_milestone_status_does_not_duplicate_progress_history(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');
        $site = Sites::create([
            'project_code' => 'SITE-MILESTONE-INTEGRITY',
            'project_name' => 'Milestone Integrity Site',
            'project_status' => 1,
            'address' => 'Test address',
            'city' => 'Dhaka',
            'district' => 'Dhaka',
            'country' => 'Bangladesh',
            'land_area' => 10,
            'land_area_unit' => 1,
            'progress' => 60,
        ]);
        $catalogMilestone = Milestone::create([
            'name' => 'Site Foundation',
            'sort_order' => 1,
        ]);
        $milestone = SiteMilestone::create([
            'site_id' => $site->id,
            'milestone_id' => $catalogMilestone->id,
            'milestone_name' => $catalogMilestone->name,
            'percentage' => 60,
            'status' => 'completed',
        ]);
        SiteProgress::create([
            'site_id' => $site->id,
            'progress_date' => now()->toDateString(),
            'progress_percentage' => 60,
            'remarks' => 'Existing progress',
        ]);

        $this->actingAs($user)
            ->put(route('sites.milestones.update', [$site->id, $milestone->id]), [
                'status' => 'completed',
            ])
            ->assertRedirect(route('projects.index'));

        $this->assertSame(1, SiteProgress::where('site_id', $site->id)->count());
    }

    private function createProject(User $manager, int $progress): Projects
    {
        $client = Client::create([
            'name' => 'Milestone Integrity Client',
            'phone' => '1234567890',
        ]);

        return Projects::create([
            'client_id' => $client->id,
            'project_manager_id' => $manager->id,
            'project_code' => 'MILESTONE-INTEGRITY-'.$progress.'-'.uniqid(),
            'project_name' => 'Milestone Integrity Project',
            'site_address' => 'Test address',
            'city' => 'Dhaka',
            'start_date' => now()->toDateString(),
            'expected_end_date' => now()->addYear()->toDateString(),
            'estimated_budget' => 100000,
            'status' => 1,
            'progress' => $progress,
        ]);
    }
}
