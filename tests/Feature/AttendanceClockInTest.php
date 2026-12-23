<?php

namespace Tests\Feature;

use App\Models\AttendanceDay;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmployeeScheduleAssignment;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Models\WorkScheduleDay;
use App\Services\AttendanceSessionCloser;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceClockInTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_clock_in_and_session_auto_closes_at_shift_end_with_scheduled_break(): void
    {
        $timezone = 'Asia/Dhaka';
        config(['attendance.timezone' => $timezone]);
        $clockInTime = CarbonImmutable::parse('2026-12-23 12:00:00', $timezone);
        CarbonImmutable::setTestNow($clockInTime);

        try {
            $this->seed(\Database\Seeders\RolePermissionSeeder::class);
            $hrManager = User::factory()->create();
            $hrManager->assignRole('HR Manager');
            $department = Department::create(['name' => 'Clock In Operations']);
            $designation = Designation::create(['department_id' => $department->id, 'name' => 'Site Engineer']);
            $employee = Employee::create([
                'employee_code' => 'EMP-CLOCKIN-01',
                'first_name' => 'Rafi',
                'last_name' => 'Hasan',
                'phone' => '01700000000',
                'joining_date' => $clockInTime->toDateString(),
                'department_id' => $department->id,
                'designation_id' => $designation->id,
                'monthly_salary' => 40000,
                'employment_type' => 'regular',
                'status' => 'active',
            ]);
            $schedule = WorkSchedule::create([
                'name' => 'Clock In Test Schedule',
                'location_type' => 'office',
                'effective_from' => $clockInTime->toDateString(),
                'shift_starts_at' => '09:00:00',
                'shift_ends_at' => '18:00:00',
                'break_minutes' => 30,
                'standard_daily_hours' => 8,
                'late_grace_minutes' => 15,
                'early_grace_minutes' => 15,
                'overtime_threshold_minutes' => 0,
                'overtime_rounding_minutes' => 0,
                'regular_overtime_multiplier' => 2,
                'weekly_holiday_overtime_multiplier' => 2,
                'public_holiday_overtime_multiplier' => 2,
                'is_active' => true,
            ]);
            foreach (range(0, 6) as $weekday) {
                WorkScheduleDay::create([
                    'work_schedule_id' => $schedule->id,
                    'weekday' => $weekday,
                    'is_working' => true,
                ]);
            }
            EmployeeScheduleAssignment::create([
                'employee_id' => $employee->id,
                'work_schedule_id' => $schedule->id,
                'starts_on' => $clockInTime->toDateString(),
            ]);

            $this->actingAs($hrManager)
                ->get(route('attendance.index'))
                ->assertOk()
                ->assertSee('value="'.$clockInTime->toDateString().'"', false)
                ->assertSee('Start attendance now');

            $clockInData = [
                'attendance_mode' => 'clock_in',
                'person_type' => 'employee',
                'person_id' => $employee->id,
                'work_date' => $clockInTime->toDateString(),
            ];
            $this->from(route('attendance.index'))
                ->post(route('attendance.sessions.store'), $clockInData)
                ->assertRedirect(route('attendance.index'))
                ->assertSessionHasNoErrors();

            $day = AttendanceDay::with('sessions')->firstOrFail();
            $session = $day->sessions->firstOrFail();
            $this->assertNull($session->ended_at);
            $this->assertSame('2026-12-23 12:00:00', $session->getRawOriginal('started_at'));
            $this->assertSame(30, $session->break_minutes);
            $this->assertSame('in_progress', $day->status);

            $this->from(route('attendance.index'))
                ->post(route('attendance.sessions.store'), $clockInData)
                ->assertRedirect(route('attendance.index'))
                ->assertSessionHasErrors('attendance');
            $this->assertSame(1, $day->sessions()->count());

            $this->from(route('attendance.index'))
                ->post(route('attendance.verify', $day), ['decision' => 'approved'])
                ->assertRedirect(route('attendance.index'))
                ->assertSessionHasErrors('attendance');

            $shiftEnd = CarbonImmutable::parse($clockInTime->toDateString().' 18:00:00', $timezone);
            $this->assertSame(1, app(AttendanceSessionCloser::class)->closeDueSessions($shiftEnd));

            $session->refresh();
            $day->refresh();
            $this->assertSame('2026-12-23 18:00:00', $session->getRawOriginal('ended_at'));
            $this->assertSame(330, $session->worked_minutes);
            $this->assertSame(330, $day->worked_minutes);
            $this->assertSame('half_day', $day->status);

            $this->from(route('attendance.index'))
                ->post(route('attendance.sessions.store'), [
                    'attendance_mode' => 'manual',
                    'person_type' => 'employee',
                    'person_id' => $employee->id,
                    'work_date' => $clockInTime->toDateString(),
                    'started_at' => $clockInTime->toDateString().'T09:00',
                    'ended_at' => $clockInTime->toDateString().'T11:00',
                    'break_minutes' => 30,
                ])
                ->assertRedirect(route('attendance.index'))
                ->assertSessionHasNoErrors();
            $this->assertDatabaseHas('attendance_sessions', [
                'attendance_day_id' => $day->id,
                'started_at' => $clockInTime->toDateString().' 09:00:00',
                'ended_at' => $clockInTime->toDateString().' 11:00:00',
                'worked_minutes' => 90,
            ]);
        } finally {
            CarbonImmutable::setTestNow();
        }
    }
}
