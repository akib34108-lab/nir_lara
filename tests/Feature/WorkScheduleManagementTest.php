<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkScheduleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_work_schedule_creation_uses_a_separate_page(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $hrManager = User::factory()->create();
        $hrManager->assignRole('HR Manager');
        $this->actingAs($hrManager);

        $this->get(route('work-schedules.index'))
            ->assertOk()
            ->assertSee(route('work-schedules.create'))
            ->assertDontSee('Create Effective-Dated Work Schedule');
        $this->get(route('work-schedules.create'))
            ->assertOk()
            ->assertSee('Create Effective-Dated Work Schedule');

        $this->post(route('work-schedules.store'), [
            'name' => 'New Field Schedule',
            'location_type' => 'site',
            'effective_from' => '2026-01-01',
            'effective_until' => '',
            'shift_starts_at' => '09:00',
            'shift_ends_at' => '18:00',
            'break_minutes' => 60,
            'standard_daily_hours' => 8,
            'late_grace_minutes' => 15,
            'early_grace_minutes' => 15,
            'overtime_threshold_minutes' => 0,
            'overtime_rounding_minutes' => 0,
            'regular_overtime_multiplier' => 2,
            'weekly_holiday_overtime_multiplier' => 2,
            'public_holiday_overtime_multiplier' => 2,
            'days' => [0, 1, 2, 3, 4],
        ])->assertRedirect(route('work-schedules.index'));

        $this->assertDatabaseHas('work_schedules', [
            'name' => 'New Field Schedule',
            'location_type' => 'site',
        ]);
    }
}
