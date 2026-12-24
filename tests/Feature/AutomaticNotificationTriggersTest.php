<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\ProjectMilestone;
use App\Models\Projects;
use App\Models\PurchaseRequest;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutomaticNotificationTriggersTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_creation_notifies_the_assigned_manager_once(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $actor = User::factory()->create();
        $actor->assignRole('Super Admin');
        $manager = User::factory()->create();
        $manager->assignRole('Project Manager');
        $client = $this->createClient();

        $this->actingAs($actor)->post(route('projects.store'), $this->projectData($client, $manager, 'CREATE'))
            ->assertRedirect(route('projects.index'));

        $notification = $manager->notifications()->sole();
        $this->assertSame('New project created', $notification->data['title']);
        $this->assertSame(0, $actor->notifications()->count());
    }

    public function test_project_reassignment_and_progress_changes_notify_the_current_manager(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $actor = User::factory()->create();
        $actor->assignRole('Super Admin');
        $oldManager = User::factory()->create();
        $oldManager->assignRole('Project Manager');
        $newManager = User::factory()->create();
        $newManager->assignRole('Project Manager');
        $project = $this->createProject($oldManager, 'ASSIGN');

        $updatedProject = $this->projectData(
            $project->client,
            $newManager,
            'ASSIGN',
            $project
        );
        $updatedProject['progress'] = 25;

        $this->actingAs($actor)
            ->put(route('projects.update', $project), $updatedProject)
            ->assertRedirect(route('projects.index'));

        $this->assertEqualsCanonicalizing(
            ['Project assigned to you', 'Project progress updated'],
            $newManager->notifications()->get()->pluck('data')->pluck('title')->all()
        );
        $this->assertSame(0, $oldManager->notifications()->count());

        $this->actingAs($actor)->post(route('projects.progress.store', $project), [
            'progress_date' => now()->toDateString(),
            'progress_percentage' => 40,
            'remarks' => 'Progress test',
        ])->assertRedirect();

        $this->assertSame(3, $newManager->notifications()->count());
        $this->assertSame(
            2,
            $newManager->notifications()->get()->filter(
                fn ($notification) => $notification->data['title'] === 'Project progress updated'
            )->count()
        );
    }

    public function test_project_milestone_progress_change_notifies_the_assigned_manager(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $actor = User::factory()->create();
        $actor->assignRole('Super Admin');
        $manager = User::factory()->create();
        $manager->assignRole('Project Manager');
        $project = $this->createProject($manager, 'MILESTONE');
        $milestone = ProjectMilestone::create([
            'project_id' => $project->id,
            'milestone_name' => 'Foundation',
            'percentage' => 60,
        ]);

        $this->actingAs($actor)
            ->put(route('projects.milestones.update', [$project->id, $milestone->id]), [
                'status' => 'completed',
            ])
            ->assertRedirect(route('projects.index'));

        $this->assertSame(
            'Project progress updated',
            $manager->notifications()->sole()->data['title']
        );
    }

    public function test_purchase_request_submission_notifies_authorized_reviewers_but_not_its_requester(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $requester = User::factory()->create();
        $requester->assignRole('Super Admin');
        $reviewer = User::factory()->create();
        $reviewer->assignRole('Project Manager');
        $unrelatedUser = User::factory()->create();
        $project = $this->createProject($requester, 'REQUEST');
        $category = MaterialCategory::create(['name' => 'Notification Materials']);
        $material = Material::create([
            'material_code' => 'MAT-NOTIFICATION-1',
            'name' => 'Notification Material',
            'category_id' => $category->id,
            'unit' => 'piece',
        ]);

        $this->actingAs($requester)->post(route('purchase-requests.store'), [
            'project_id' => $project->id,
            'purpose' => 'Notification test',
            'items' => [[
                'material_id' => $material->id,
                'requested_quantity' => 2,
                'required_date' => now()->addWeek()->toDateString(),
            ]],
        ])->assertRedirect();

        $this->assertSame(
            'Purchase request submitted for review',
            $reviewer->notifications()->sole()->data['title']
        );
        $this->assertSame(0, $requester->notifications()->count());
        $this->assertSame(0, $unrelatedUser->notifications()->count());
        $this->assertSame('Pending', PurchaseRequest::sole()->status);
    }

    public function test_rejected_purchase_request_notifies_its_requester(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $requester = User::factory()->create();
        $approver = User::factory()->create();
        $approver->assignRole('Project Manager');
        $project = $this->createProject($approver, 'REJECT');
        $purchaseRequest = PurchaseRequest::create([
            'request_number' => 'PR-REJECT-TEST',
            'project_id' => $project->id,
            'requester_id' => $requester->id,
            'purpose' => 'Rejection notification test',
            'status' => 'Pending',
        ]);

        $this->actingAs($approver)
            ->post(route('purchase-requests.reject', $purchaseRequest), [
                'approval_remarks' => 'Not approved',
            ])
            ->assertRedirect(route('purchase-requests.show', $purchaseRequest));

        $this->assertSame(
            'Purchase request rejected',
            $requester->notifications()->sole()->data['title']
        );
    }

    private function createClient(): Client
    {
        return Client::create([
            'name' => 'Automatic Notification Client',
            'phone' => '1234567890',
        ]);
    }

    private function createProject(User $manager, string $suffix): Projects
    {
        return Projects::create([
            'client_id' => $this->createClient()->id,
            'project_manager_id' => $manager->id,
            'project_code' => 'NOTIFY-'.$suffix,
            'project_name' => 'Notification Project '.$suffix,
            'site_address' => 'Test address',
            'city' => 'Dhaka',
            'start_date' => now()->toDateString(),
            'expected_end_date' => now()->addYear()->toDateString(),
            'estimated_budget' => 100000,
            'status' => 1,
            'progress' => 0,
        ]);
    }

    private function projectData(
        Client $client,
        User $manager,
        string $suffix,
        ?Projects $project = null
    ): array {
        return [
            'client_id' => $client->id,
            'project_manager_id' => $manager->id,
            'project_code' => $project?->project_code ?? 'NOTIFY-'.$suffix,
            'project_name' => $project?->project_name ?? 'Notification Project '.$suffix,
            'description' => $project?->description,
            'site_address' => $project?->site_address ?? 'Test address',
            'city' => $project?->city ?? 'Dhaka',
            'start_date' => $project?->start_date ?? now()->toDateString(),
            'expected_end_date' => $project?->expected_end_date ?? now()->addYear()->toDateString(),
            'actual_end_date' => $project?->actual_end_date,
            'estimated_budget' => $project?->estimated_budget ?? 100000,
            'status' => $project?->status ?? 1,
            'progress' => $project?->progress ?? 0,
        ];
    }
}
