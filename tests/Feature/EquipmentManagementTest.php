<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentAssignment;
use App\Models\EquipmentCategory;
use App\Models\EquipmentUsageRecord;
use App\Models\Projects;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EquipmentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_fuel_cost_and_overnight_usage_duration_are_calculated_by_the_server(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $project = $this->createProject($admin);
        $equipment = $this->createEquipment();
        $this->assignEquipment($equipment, $project, $admin);
        $this->actingAs($admin);

        $this->post(route('equipment-fuel.store'), [
            'equipment_id' => $equipment->id,
            'project_id' => $project->id,
            'fuel_type' => 'diesel',
            'quantity' => 12.5,
            'unit' => 'Litre',
            'unit_price' => 100,
            'fuel_date' => '2025-07-14',
        ])->assertRedirect(route('equipment-fuel.index'));

        $this->assertDatabaseHas('equipment_fuel_records', [
            'equipment_id' => $equipment->id,
            'total_cost' => 1250,
        ]);

        $this->post(route('equipment-usage-history.store'), [
            'equipment_id' => $equipment->id,
            'project_id' => $project->id,
            'started_at' => '2025-07-14T23:00',
            'ended_at' => '2025-07-15T01:00',
        ])->assertRedirect(route('equipment-usage-history.index'));

        $this->assertDatabaseHas('equipment_usage_records', [
            'equipment_id' => $equipment->id,
            'duration_minutes' => 120,
        ]);

        $assignment = EquipmentAssignment::firstOrFail();
        $assignment->update(['status' => 'returned', 'actual_return_on' => '2025-07-20']);
        $equipment->update(['operational_status' => 'retired']);
        $usage = EquipmentUsageRecord::firstOrFail();

        $this->put(route('equipment-usage-history.update', $usage), [
            'equipment_id' => $equipment->id,
            'project_id' => $project->id,
            'started_at' => '2025-07-14T23:00',
            'ended_at' => '2025-07-15T01:00',
            'notes' => 'Historical correction',
        ])->assertRedirect(route('equipment-usage-history.show', $usage));

        $this->assertDatabaseHas('equipment_usage_records', [
            'id' => $usage->id,
            'notes' => 'Historical correction',
        ]);
    }

    public function test_project_manager_cannot_return_equipment_assigned_to_another_project(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $manager = User::factory()->create();
        $manager->assignRole('Project Manager');
        $managedProject = $this->createProject($manager);
        $otherManager = User::factory()->create();
        $otherProject = $this->createProject($otherManager, 'OTHER-1');
        $equipment = $this->createEquipment();
        $assignment = $this->assignEquipment($equipment, $otherProject, $otherManager);

        $this->actingAs($manager)
            ->post(route('equipment-assignments.return', $assignment), [
                'actual_return_on' => '2025-07-15',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('equipment_assignments', [
            'id' => $assignment->id,
            'status' => 'active',
            'project_id' => $otherProject->id,
        ]);
        $this->assertNotSame($managedProject->id, $otherProject->id);
    }

    public function test_assigned_equipment_cannot_be_assigned_again_or_put_into_maintenance(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $project = $this->createProject($admin);
        $equipment = $this->createEquipment();
        $this->assignEquipment($equipment, $project, $admin);
        $this->actingAs($admin);

        $this->from(route('equipment-assignments.create'))
            ->post(route('equipment-assignments.store'), [
                'equipment_id' => $equipment->id,
                'project_id' => $project->id,
                'assigned_on' => '2025-01-02',
            ])
            ->assertSessionHasErrors('equipment_id');

        $this->from(route('equipment-maintenance.create'))
            ->post(route('equipment-maintenance.store'), [
                'equipment_id' => $equipment->id,
                'maintenance_type' => 'repair',
                'maintenance_date' => '2025-01-02',
                'maintenance_cost' => 100,
                'status' => 'in_progress',
            ])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('equipment_assignments', 1);
        $this->assertDatabaseCount('equipment_maintenance_records', 0);
    }

    private function createEquipment(): Equipment
    {
        $category = EquipmentCategory::create([
            'name' => 'Excavator',
            'status' => 'active',
        ]);

        return Equipment::create([
            'equipment_code' => 'EQ-000001',
            'name' => 'Test Excavator',
            'equipment_category_id' => $category->id,
            'operational_status' => 'available',
            'meter_type' => 'operating_hours',
        ]);
    }

    private function createProject(User $manager, string $code = 'PRJ-1'): Projects
    {
        $clientId = DB::table('clients')->insertGetId([
            'name' => 'Test Client '.$code,
            'phone' => '01700000000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Projects::create([
            'client_id' => $clientId,
            'project_manager_id' => $manager->id,
            'project_code' => $code,
            'project_name' => 'Test Project '.$code,
            'site_address' => 'Test address',
            'start_date' => '2025-01-01',
            'expected_end_date' => '2026-01-01',
            'estimated_budget' => 100000,
            'status' => 'active',
            'progress' => 0,
        ]);
    }

    private function assignEquipment(Equipment $equipment, Projects $project, User $assignedBy): EquipmentAssignment
    {
        return EquipmentAssignment::create([
            'equipment_id' => $equipment->id,
            'project_id' => $project->id,
            'assigned_on' => '2025-01-01',
            'status' => 'active',
            'assigned_by' => $assignedBy->id,
        ]);
    }
}
