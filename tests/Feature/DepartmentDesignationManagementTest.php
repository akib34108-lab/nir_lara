<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Designation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentDesignationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_department_and_designation_rows_render_in_view_mode_and_keep_their_update_routes(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $hrManager = User::factory()->create();
        $hrManager->assignRole('HR Manager');
        $department = Department::create([
            'name' => 'Field Operations',
            'description' => 'Construction site operations',
        ]);
        $otherDepartment = Department::create(['name' => 'Engineering']);
        $designation = Designation::create([
            'department_id' => $department->id,
            'name' => 'Site Engineer',
            'description' => 'Supervises construction work',
        ]);

        $this->actingAs($hrManager)
            ->get(route('departments.index'))
            ->assertOk()
            ->assertSee('<div class="font-weight-bold">Field Operations</div>', false)
            ->assertSee('data-row-edit', false)
            ->assertSee('data-row-cancel', false)
            ->assertSee('department-update-'.$department->id, false);

        $this->get(route('designations.index'))
            ->assertOk()
            ->assertSee('<div class="font-weight-bold">Site Engineer</div>', false)
            ->assertSee($department->name)
            ->assertSee('data-row-edit', false)
            ->assertSee('data-row-cancel', false)
            ->assertSee('designation-update-'.$designation->id, false);

        $this->put(route('departments.update', $department), [
            'name' => 'Site Operations',
            'description' => 'Updated site operations',
            'is_active' => 0,
        ])->assertRedirect();

        $this->assertDatabaseHas('departments', [
            'id' => $department->id,
            'name' => 'Site Operations',
            'description' => 'Updated site operations',
            'is_active' => 0,
        ]);

        $this->put(route('designations.update', $designation), [
            'department_id' => $otherDepartment->id,
            'name' => 'Senior Site Engineer',
            'description' => 'Leads construction site engineering',
            'is_active' => 0,
        ])->assertRedirect();

        $this->assertDatabaseHas('designations', [
            'id' => $designation->id,
            'department_id' => $otherDepartment->id,
            'name' => 'Senior Site Engineer',
            'description' => 'Leads construction site engineering',
            'is_active' => 0,
        ]);
    }
}
