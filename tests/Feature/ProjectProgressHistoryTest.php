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
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProjectProgressHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_completing_a_milestone_saves_the_updated_progress_to_history(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');
        $project = $this->createProject($user, 0);
        $milestone = ProjectMilestone::create([
            'project_id' => $project->id,
            'milestone_name' => 'Foundation',
            'percentage' => 70,
        ]);

        $response = $this->actingAs($user)->put(
            route('projects.milestones.update', [$project->id, $milestone->id]),
            ['status' => 'completed']
        );

        $response->assertRedirect(route('projects.index'));
        $this->assertSame(70, (int) $project->fresh()->progress);
        $this->assertDatabaseHas('project_progress', [
            'project_id' => $project->id,
            'progress_percentage' => 70,
            'remarks' => 'Milestone completed: Foundation',
            'created_by' => $user->id,
        ]);
    }

    public function test_project_progress_edits_are_recorded_and_new_same_day_history_is_shown_first(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');
        $project = $this->createProject($user, 70);
        ProjectProgress::create([
            'project_id' => $project->id,
            'progress_date' => now()->toDateString(),
            'progress_percentage' => 70,
            'remarks' => 'Earlier update',
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)->put(route('projects.update', $project), [
            'client_id' => $project->client_id,
            'project_manager_id' => $user->id,
            'project_code' => $project->project_code,
            'project_name' => $project->project_name,
            'description' => $project->description,
            'site_address' => $project->site_address,
            'city' => $project->city,
            'start_date' => $project->start_date,
            'expected_end_date' => $project->expected_end_date,
            'actual_end_date' => $project->actual_end_date,
            'estimated_budget' => $project->estimated_budget,
            'status' => $project->status,
            'progress' => 0,
        ])->assertRedirect(route('projects.index'));

        $this->assertSame(0, (int) $project->fresh()->progress);

        $response = $this->actingAs($user)->get(route('projects.show', $project));
        $response->assertOk();
        $response->assertSeeInOrder([
            'badge badge-success">0%</span>',
            'badge badge-success">70%</span>',
        ], false);
    }

    public function test_property_projects_are_listed_with_view_and_delete_actions_in_construction(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $site = $this->createPropertyProject('Property Project Test');

        $this->actingAs($admin)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('href="#project-list"', false)
            ->assertSee('href="#property-management-projects"', false)
            ->assertSee($site->project_name)
            ->assertSee(route('sites.show', ['site' => $site->id, 'from' => 'projects']), false)
            ->assertSee(route('projects.property-projects.destroy', $site), false)
            ->assertDontSee(route('sites.edit', $site), false);

        $this->actingAs($admin)
            ->get(route('sites.show', ['site' => $site->id, 'from' => 'projects']))
            ->assertOk()
            ->assertSee(route('projects.index'), false);

        $this->actingAs($admin)
            ->delete(route('projects.property-projects.destroy', $site))
            ->assertRedirect(route('projects.index'));

        $this->assertSoftDeleted('sites', ['id' => $site->id]);

        $projectManager = User::factory()->create();
        $projectManager->assignRole('Project Manager');
        $visibleSite = $this->createPropertyProject('Visible To Project Manager');

        $this->actingAs($projectManager)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee(route('sites.show', ['site' => $visibleSite->id, 'from' => 'projects']), false)
            ->assertDontSee(route('projects.property-projects.destroy', $visibleSite), false);

        $this->actingAs($projectManager)
            ->get(route('sites.show', ['site' => $visibleSite->id, 'from' => 'projects']))
            ->assertOk();
    }

    public function test_share_based_projects_can_track_milestone_progress(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');
        $site = $this->createPropertyProject('Share Progress Test');
        $milestones = Milestone::orderBy('sort_order')->take(2)->get();

        $this->actingAs($user)
            ->post(route('sites.milestones.store', $site), [
                'milestones' => [
                    [
                        'site_milestone_id' => '',
                        'milestone_id' => $milestones[0]->id,
                        'percentage' => '60',
                    ],
                    [
                        'site_milestone_id' => '',
                        'milestone_id' => $milestones[1]->id,
                        'percentage' => '40',
                    ],
                ],
            ])
            ->assertRedirect(route('sites.milestones.create', $site));

        $assignedMilestone = SiteMilestone::where('site_id', $site->id)
            ->where('milestone_id', $milestones[0]->id)
            ->sole();

        $this->actingAs($user)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Update Progress')
            ->assertSee(route('sites.milestones.create', $site), false)
            ->assertSee('0%', false);

        $this->actingAs($user)
            ->put(route('sites.milestones.update', [
                'site' => $site->id,
                'siteMilestone' => $assignedMilestone->id,
            ]), ['status' => 'completed'])
            ->assertRedirect(route('projects.index'));

        $this->assertSame(60, (int) $site->fresh()->progress);
        $this->assertDatabaseHas('site_progress', [
            'site_id' => $site->id,
            'progress_percentage' => 60,
            'remarks' => 'Milestone completed: '.$milestones[0]->name,
            'created_by' => $user->id,
        ]);
        $this->assertSame(1, SiteProgress::where('site_id', $site->id)->count());

        $this->actingAs($user)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('60%', false);
    }

    public function test_milestone_setup_emits_the_add_more_handler_before_the_page_footer(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Route::get('/test-dashboard', fn () => response()->noContent())->name('dashboard');
        $user = User::factory()->create();
        $user->assignRole('Super Admin');
        $project = $this->createProject($user, 0);

        $response = $this->actingAs($user)
            ->get(route('projects.milestones.create', $project))
            ->assertOk();

        $response->assertSeeInOrder([
                "$('#addMilestone').on('click'",
                '</body>',
            ], false);

        $document = new \DOMDocument();
        $previousLibxmlErrorSetting = libxml_use_internal_errors(true);
        $document->loadHTML($response->getContent());
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlErrorSetting);
        $xpath = new \DOMXPath($document);

        $this->assertSame(
            1,
            $xpath->query(
                '//div[contains(concat(" ", normalize-space(@class), " "), " main-panel ")]/footer[contains(concat(" ", normalize-space(@class), " "), " footer ")]'
            )->length
        );
        $this->assertSame(0, $xpath->query('//*[@id="milestonePopoverContent"]//footer')->length);
    }

    public function test_milestone_catalog_and_project_assignments_are_saved_separately(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');
        $project = $this->createProject($user, 0);

        $this->assertSame([
            'Land Development',
            'Architectural Design',
            'Engineering & Consultancy',
            'Soil Testing',
            'Foundation Work',
            'Structural Construction',
            'Brick & Masonry Work',
            'Roofing & Slab Work',
            'Electrical Work',
            'Plumbing & Sanitary',
            'Lift & Elevator',
            'Flooring & Tiles',
        ], Milestone::orderBy('sort_order')->pluck('name')->all());

        $catalogResponse = $this->actingAs($user)
            ->postJson(route('milestones.catalog.store'), [
                'milestone_name' => '  Facade Installation  ',
            ])
            ->assertCreated()
            ->assertJsonPath('name', 'Facade Installation');
        $catalogId = $catalogResponse->json('id');
        $this->actingAs($user)
            ->postJson(route('milestones.catalog.store'), [
                'milestone_name' => 'Facade Installation',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('milestone_name');

        $this->actingAs($user)
            ->post(route('projects.milestones.store', $project), [
                'milestones' => [[
                    'project_milestone_id' => '',
                    'milestone_id' => $catalogId,
                    'percentage' => '100',
                ]],
            ])
            ->assertRedirect(route('projects.milestones.create', $project));

        $assignment = ProjectMilestone::query()->where('project_id', $project->id)->sole();
        $this->assertSame((int) $catalogId, (int) $assignment->milestone_id);
        $this->assertSame('Facade Installation', $assignment->milestone_name);
        $this->assertDatabaseCount('project_milestones', 1);

        $this->actingAs($user)
            ->get(route('projects.milestones.create', $project))
            ->assertOk()
            ->assertSeeInOrder([
                'value="'.$catalogId.'"',
                'selected>',
            ], false);

        $this->actingAs($user)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Manage Milestones')
            ->assertSee(route('projects.milestones.create', $project), false);

        $this->actingAs($user)
            ->post(route('projects.milestones.store', $project), [
                'milestones' => [[
                    'project_milestone_id' => $assignment->id,
                    'milestone_id' => $catalogId,
                    'percentage' => '100',
                ]],
            ])
            ->assertRedirect(route('projects.milestones.create', $project));

        $this->assertDatabaseCount('project_milestones', 1);
    }

    public function test_project_creation_does_not_redirect_to_or_create_milestones(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');
        $client = Client::create([
            'name' => 'Project Creation Client',
            'phone' => '1234567890',
        ]);

        $this->actingAs($user)
            ->post(route('projects.store'), [
                'client_id' => $client->id,
                'project_manager_id' => $user->id,
                'project_code' => 'PR-CREATE-01',
                'project_name' => 'Project Created Without Milestones',
                'site_address' => 'Test address',
                'city' => 'Dhaka',
                'start_date' => '2026-12-01',
                'expected_end_date' => '2027-12-01',
                'estimated_budget' => '100000.00',
                'status' => 1,
                'progress' => 0,
            ])
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseHas('projects', ['project_code' => 'PR-CREATE-01']);
        $this->assertDatabaseCount('project_milestones', 0);
    }

    public function test_history_sync_records_an_existing_current_percentage_once(): void
    {
        $user = User::factory()->create();
        $project = $this->createProject($user, 0);
        ProjectProgress::create([
            'project_id' => $project->id,
            'progress_date' => now()->toDateString(),
            'progress_percentage' => 70,
        ]);
        $migration = require database_path('migrations/2026_11_23_000000_sync_project_progress_history.php');

        $migration->up();
        $migration->up();

        $this->assertSame(
            0,
            (int) $project->progressHistory()->latest('progress_date')->latest('id')->value('progress_percentage')
        );
        $this->assertDatabaseCount('project_progress', 2);
    }

    private function createProject(User $manager, int $progress): Projects
    {
        $client = Client::create([
            'name' => 'Progress Test Client',
            'phone' => '1234567890',
        ]);

        return Projects::create([
            'client_id' => $client->id,
            'project_manager_id' => $manager->id,
            'project_code' => 'PR-TEST',
            'project_name' => 'Progress Test Project',
            'site_address' => 'Test address',
            'city' => 'Test city',
            'start_date' => '2026-01-01',
            'expected_end_date' => '2027-01-01',
            'estimated_budget' => 100000,
            'status' => 1,
            'progress' => $progress,
        ]);
    }

    private function createPropertyProject(string $name): Sites
    {
        return Sites::create([
            'project_code' => 'SITE-'.str_replace(' ', '-', strtoupper($name)),
            'project_name' => $name,
            'project_status' => 1,
            'address' => 'Property project address',
            'city' => 'Dhaka',
            'district' => 'Dhaka',
            'country' => 'Bangladesh',
            'land_area' => 10,
            'land_area_unit' => 1,
        ]);
    }
}
