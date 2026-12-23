<?php

namespace Tests\Feature;

use App\Models\AttendanceDay;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceSession;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmployeeAssignment;
use App\Models\EmployeeScheduleAssignment;
use App\Models\LeaveEntitlement;
use App\Models\LeaveType;
use App\Models\PayrollLine;
use App\Models\PayrollRun;
use App\Models\SiteWorker;
use App\Models\SiteManagerAssignment;
use App\Models\Sites;
use App\Models\WorkSchedule;
use App\Services\AttendanceCalculator;
use App\Services\PayrollCalculator;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HumanResourceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_hr_manager_can_manage_an_employee_without_creating_a_login_account(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $hrManager = User::factory()->create();
        $hrManager->assignRole('HR Manager');
        $department = Department::create(['name' => 'Operations']);
        $designation = Designation::create(['department_id' => $department->id, 'name' => 'Site Engineer']);

        $this->actingAs($hrManager)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Human Resource Management')
            ->assertSee('Human Resource')
            ->assertDontSee('Projects Portfolio');

        $this->actingAs($hrManager)
            ->get(route('employees.create'))
            ->assertOk()
            ->assertSee('Create Employee');

        $this->post(route('employees.store'), [
            'first_name' => 'Nadia',
            'last_name' => 'Rahman',
            'email' => 'nadia@example.test',
            'phone' => '01700000000',
            'joining_date' => '2025-01-15',
            'department_id' => $department->id,
            'designation_id' => $designation->id,
            'monthly_salary' => 50000,
            'employment_type' => 'regular',
            'status' => 'active',
        ])->assertRedirect(route('employees.index'));

        $this->assertDatabaseHas('employees', [
            'first_name' => 'Nadia',
            'last_name' => 'Rahman',
            'department_id' => $department->id,
            'designation_id' => $designation->id,
        ]);
        $this->assertSame(1, User::count());
        $employee = Employee::where('first_name', 'Nadia')->firstOrFail();
        $this->assertNull($employee->user);
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('employees', 'user_id'));
        $this->get(route('employees.show', $employee))
            ->assertOk()
            ->assertSee('No login account is linked to this employee.')
            ->assertSee('Create Login Account');
        $this->get(route('employees.index'))->assertOk()->assertSee('No account');
    }

    public function test_employee_creation_can_create_a_linked_user_account_with_a_hashed_password(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $hrManager = User::factory()->create();
        $hrManager->assignRole('HR Manager');
        $department = Department::create(['name' => 'Operations']);
        $designation = Designation::create(['department_id' => $department->id, 'name' => 'Project Manager']);

        $this->actingAs($hrManager)->post(route('employees.store'), [
            'first_name' => 'Rafi',
            'last_name' => 'Hasan',
            'email' => 'rafi.employee@example.test',
            'phone' => '01700000001',
            'joining_date' => '2025-01-15',
            'department_id' => $department->id,
            'designation_id' => $designation->id,
            'monthly_salary' => 50000,
            'employment_type' => 'regular',
            'status' => 'active',
            'create_login_account' => '1',
            'account_email' => 'rafi.login@example.test',
            'account_password' => 'secure-password',
            'account_password_confirmation' => 'secure-password',
        ])->assertRedirect(route('employees.index'));

        $employee = Employee::where('first_name', 'Rafi')->firstOrFail();
        $user = User::where('email', 'rafi.login@example.test')->firstOrFail();
        $this->assertSame($user->id, $employee->user_id);
        $this->assertSame($employee->id, $user->employee->id);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('secure-password', $user->password));

        $user->assignRole('Project Manager');
        $this->assertTrue($employee->fresh('user.roles')->user->hasRole('Project Manager'));
        $this->get(route('employees.show', $employee))
            ->assertOk()
            ->assertSee('rafi.login@example.test')
            ->assertSee('Project Manager');
    }

    public function test_employee_account_can_be_created_later_and_deleting_employee_preserves_the_user(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $hrManager = User::factory()->create();
        $hrManager->assignRole('HR Manager');
        $employee = $this->createEmployee();

        $this->actingAs($hrManager)->post(route('employees.user-account.store', $employee), [
            'account_email' => 'later.employee@example.test',
            'account_password' => 'secure-password',
            'account_password_confirmation' => 'secure-password',
        ])->assertRedirect(route('employees.show', $employee));

        $user = User::where('email', 'later.employee@example.test')->firstOrFail();
        $this->assertSame($employee->id, $user->employee->id);
        $this->assertSame(1, Employee::count());

        $this->from(route('employees.show', $employee))
            ->post(route('employees.user-account.store', $employee), [
                'account_email' => 'second.account@example.test',
                'account_password' => 'secure-password',
                'account_password_confirmation' => 'secure-password',
            ])
            ->assertRedirect(route('employees.show', $employee))
            ->assertSessionHasErrors('employee');
        $this->assertSame(2, User::count());

        $this->delete(route('employees.destroy', $employee))->assertRedirect(route('employees.index'));

        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => $user->email]);
        $this->assertSame(0, Employee::count());
    }

    public function test_employee_login_account_rejects_duplicate_user_email_and_invalid_confirmation(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $hrManager = User::factory()->create(['email' => 'existing@example.test']);
        $hrManager->assignRole('HR Manager');
        $department = Department::create(['name' => 'Operations']);
        $designation = Designation::create(['department_id' => $department->id, 'name' => 'Project Manager']);
        $data = [
            'first_name' => 'Duplicate',
            'last_name' => 'Email',
            'phone' => '01700000002',
            'joining_date' => '2025-01-15',
            'department_id' => $department->id,
            'designation_id' => $designation->id,
            'monthly_salary' => 50000,
            'employment_type' => 'regular',
            'status' => 'active',
            'create_login_account' => '1',
            'account_email' => 'existing@example.test',
            'account_password' => 'secure-password',
            'account_password_confirmation' => 'different-password',
        ];

        $this->actingAs($hrManager)
            ->from(route('employees.create'))
            ->post(route('employees.store'), $data)
            ->assertRedirect(route('employees.create'))
            ->assertSessionHasErrors(['account_email', 'account_password']);

        $this->assertSame(0, Employee::count());
        $this->assertSame(1, User::count());
    }

    public function test_attendance_summary_applies_status_grace_break_and_overtime_rules(): void
    {
        $schedule = WorkSchedule::where('location_type', 'office')->firstOrFail();
        $calculator = new AttendanceCalculator();
        $date = CarbonImmutable::parse('2026-12-20');

        $lateSession = AttendanceSession::make([
            'started_at' => '2026-12-20 09:16:00',
            'ended_at' => '2026-12-20 18:00:00',
            'worked_minutes' => 480,
        ]);
        $lateSummary = $calculator->summarize($schedule, $date, new EloquentCollection([$lateSession]));

        $this->assertSame('present', $lateSummary['status']);
        $this->assertTrue($lateSummary['is_late']);
        $this->assertFalse($lateSummary['is_early_leave']);
        $this->assertSame(0, $lateSummary['overtime_minutes']);

        $overtimeSession = AttendanceSession::make([
            'started_at' => '2026-12-20 09:00:00',
            'ended_at' => '2026-12-20 19:15:00',
            'worked_minutes' => 555,
        ]);
        $overtimeSummary = $calculator->summarize($schedule, $date, new EloquentCollection([$overtimeSession]));

        $this->assertSame(555, $overtimeSummary['worked_minutes']);
        $this->assertSame(75, $overtimeSummary['overtime_minutes']);
    }

    public function test_leave_approval_is_blocked_until_policy_and_employee_entitlement_are_configured(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $hrManager = User::factory()->create();
        $hrManager->assignRole('HR Manager');
        $employee = $this->createEmployee();
        $leaveType = LeaveType::where('code', 'annual')->firstOrFail();
        $requestData = [
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'starts_on' => '2026-11-02',
            'ends_on' => '2026-11-04',
            'reason' => 'Family commitment',
        ];

        $this->actingAs($hrManager)
            ->from(route('leave-requests.index'))
            ->post(route('leave-requests.store'), $requestData)
            ->assertRedirect(route('leave-requests.index'))
            ->assertSessionHasErrors('leave_type_id');

        $leaveType->update(['annual_quota_days' => 14]);
        LeaveEntitlement::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'year' => 2026,
            'allocated_days' => 10,
            'carried_forward_days' => 0,
            'configured_by' => $hrManager->id,
        ]);

        $this->post(route('leave-requests.store'), $requestData)->assertRedirect();
        $leaveRequest = \App\Models\LeaveRequest::firstOrFail();
        $this->assertSame('pending_hr_review', $leaveRequest->status);
        $this->assertSame('3.00', $leaveRequest->requested_days);

        $this->post(route('leave-requests.hr-decision', $leaveRequest), [
            'decision' => 'approved',
            'remarks' => 'Approved by HR',
        ])->assertRedirect();

        $this->assertDatabaseHas('leave_requests', ['id' => $leaveRequest->id, 'status' => 'approved']);
        $this->assertDatabaseHas('leave_approval_events', [
            'leave_request_id' => $leaveRequest->id,
            'stage' => 'hr',
            'decision' => 'approved',
        ]);
    }

    public function test_site_leave_waits_for_each_active_manager_before_hr_approval(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $hrManager = User::factory()->create();
        $hrManager->assignRole('HR Manager');
        $firstManager = User::factory()->create();
        $firstManager->assignRole('Project Manager');
        $secondManager = User::factory()->create();
        $secondManager->assignRole('Project Manager');
        $employee = $this->createEmployee();
        $site = Sites::create([
            'project_code' => 'HR-LEAVE-SITE',
            'project_name' => 'Leave Review Site',
            'address' => '1 Example Road',
            'city' => 'Dhaka',
            'district' => 'Dhaka',
            'land_area' => 10,
        ]);
        $siteSchedule = WorkSchedule::where('location_type', 'site')->firstOrFail();
        EmployeeScheduleAssignment::create([
            'employee_id' => $employee->id,
            'work_schedule_id' => $siteSchedule->id,
            'starts_on' => '2026-01-01',
        ]);
        EmployeeAssignment::create([
            'employee_id' => $employee->id,
            'site_id' => $site->id,
            'assignment_role' => 'Site engineer',
            'starts_on' => '2026-01-01',
        ]);
        foreach ([$firstManager, $secondManager] as $manager) {
            SiteManagerAssignment::create([
                'site_id' => $site->id,
                'user_id' => $manager->id,
                'starts_on' => '2026-01-01',
            ]);
        }
        $leaveType = LeaveType::where('code', 'annual')->firstOrFail();
        $leaveType->update(['annual_quota_days' => 14]);
        LeaveEntitlement::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'year' => 2026,
            'allocated_days' => 10,
            'configured_by' => $hrManager->id,
        ]);

        $this->actingAs($hrManager)->post(route('leave-requests.store'), [
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'starts_on' => '2026-11-02',
            'ends_on' => '2026-11-03',
            'reason' => 'Family commitment',
        ])->assertRedirect();
        $leaveRequest = \App\Models\LeaveRequest::firstOrFail();
        $this->assertSame('pending_project_review', $leaveRequest->status);
        $this->assertSame(2, $leaveRequest->requiredApprovers()->count());

        $this->actingAs($firstManager)->post(route('leave-requests.project-decision', $leaveRequest), [
            'decision' => 'approved',
        ])->assertRedirect();
        $this->assertSame('pending_project_review', $leaveRequest->fresh()->status);

        $this->actingAs($secondManager)->post(route('leave-requests.project-decision', $leaveRequest), [
            'decision' => 'approved',
        ])->assertRedirect();
        $this->assertSame('pending_hr_review', $leaveRequest->fresh()->status);

        $this->actingAs($hrManager)->post(route('leave-requests.hr-decision', $leaveRequest), [
            'decision' => 'approved',
        ])->assertRedirect();
        $this->assertSame('approved', $leaveRequest->fresh()->status);
        $this->assertSame(4, $leaveRequest->events()->count());
    }

    public function test_payroll_calculates_overtime_and_rejects_unverified_attendance(): void
    {
        $employee = $this->createEmployee(['monthly_salary' => 30000, 'overtime_hourly_rate' => 100]);
        $schedule = WorkSchedule::where('location_type', 'office')->firstOrFail();
        EmployeeScheduleAssignment::create([
            'employee_id' => $employee->id,
            'work_schedule_id' => $schedule->id,
            'starts_on' => '2026-12-01',
            'ends_on' => '2026-12-31',
        ]);
        $day = AttendanceDay::create([
            'employee_id' => $employee->id,
            'work_schedule_id' => $schedule->id,
            'work_date' => '2026-12-20',
            'status' => 'present',
            'worked_minutes' => 540,
            'overtime_minutes' => 60,
            'verification_status' => 'verified',
        ]);
        $day->load('schedule.days');

        $calculator = new PayrollCalculator();
        $amounts = $calculator->calculate($employee, 2026, 12, new EloquentCollection([$day]));
        $this->assertSame(200.0, $amounts['overtime_amount']);
        $this->assertSame(30200.0, $amounts['net_amount']);

        $day->update(['verification_status' => 'unverified']);
        $this->expectException(ValidationException::class);
        $calculator->calculate($employee, 2026, 12, new EloquentCollection([$day->fresh('schedule.days')]));
    }

    public function test_project_managers_cannot_view_employee_or_payroll_salary_records(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $projectManager = User::factory()->create();
        $projectManager->assignRole('Project Manager');

        $this->actingAs($projectManager)
            ->get(route('employees.index'))
            ->assertForbidden();
        $this->get(route('payrolls.index'))->assertForbidden();
    }

    public function test_hr_pages_render_and_company_admin_authorizes_partial_payroll_payments(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $hrManager = User::factory()->create();
        $hrManager->assignRole('HR Manager');
        $companyAdmin = User::factory()->create();
        $companyAdmin->assignRole('Company Admin');

        $this->actingAs($hrManager);
        foreach ([
            'departments.index',
            'designations.index',
            'employees.index',
            'site-workers.index',
            'employee-assignments.index',
            'site-manager-assignments.index',
            'work-schedules.index',
            'attendance.index',
            'leave-requests.index',
            'payrolls.index',
            'employee-documents.index',
            'job-applications.index',
            'trainings.index',
            'safety-training-records.index',
        ] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }

        $payroll = PayrollRun::create([
            'period_year' => 2026,
            'period_month' => 1,
            'status' => 'pending_approval',
            'prepared_by' => $hrManager->id,
        ]);
        $line = PayrollLine::create([
            'payroll_run_id' => $payroll->id,
            'employee_id' => $this->createEmployee()->id,
            'base_salary' => 100,
            'worked_days' => 1,
            'overtime_minutes' => 0,
            'overtime_amount' => 0,
            'deductions' => 0,
            'net_amount' => 100,
        ]);

        $this->post(route('payrolls.approve', $payroll))->assertForbidden();

        $this->actingAs($companyAdmin)
            ->post(route('payrolls.approve', $payroll))
            ->assertRedirect();
        $this->post(route('payroll-lines.payments.store', $line), [
            'amount' => 60,
            'paid_on' => now()->toDateString(),
            'reference' => 'PAY-001',
        ])->assertRedirect();
        $this->post(route('payroll-lines.payments.store', $line), [
            'amount' => 40,
            'paid_on' => now()->toDateString(),
            'reference' => 'PAY-002',
        ])->assertRedirect();
        $this->from(route('payrolls.show', $payroll))
            ->post(route('payroll-lines.payments.store', $line), [
                'amount' => 1,
                'paid_on' => now()->toDateString(),
            ])
            ->assertRedirect(route('payrolls.show', $payroll))
            ->assertSessionHasErrors('amount');

        $this->assertSame(100.0, (float) $line->payments()->sum('amount'));
        $this->assertDatabaseHas('payroll_events', ['payroll_run_id' => $payroll->id, 'event_type' => 'approved']);
        $this->assertSame('approved', $payroll->fresh()->status);
    }

    public function test_hr_corrections_reopen_verified_attendance_and_audit_session_removal(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $hrManager = User::factory()->create();
        $hrManager->assignRole('HR Manager');
        $employee = $this->createEmployee();
        $schedule = WorkSchedule::where('location_type', 'office')->firstOrFail();
        $workDate = now()->subDay()->toDateString();
        $day = AttendanceDay::create([
            'employee_id' => $employee->id,
            'work_schedule_id' => $schedule->id,
            'work_date' => $workDate,
            'status' => 'present',
            'worked_minutes' => 480,
            'verification_status' => 'verified',
            'verified_by' => $hrManager->id,
            'verified_at' => now(),
        ]);
        $session = $day->sessions()->create([
            'started_at' => $workDate.' 09:00:00',
            'ended_at' => $workDate.' 18:00:00',
            'break_minutes' => 60,
            'worked_minutes' => 480,
            'recorded_by' => $hrManager->id,
        ]);

        $this->actingAs($hrManager)
            ->post(route('attendance.reopen', $day), ['reason' => 'Incorrect recorded end time'])
            ->assertRedirect();
        $this->assertSame('unverified', $day->fresh()->verification_status);
        $this->assertSame(2, (int) $day->fresh()->revision);

        $this->delete(route('attendance.sessions.destroy', $session), ['reason' => 'Removing the incorrect session'])
            ->assertRedirect();

        $this->assertDatabaseMissing('attendance_sessions', ['id' => $session->id]);
        $this->assertSame('unverified', $day->fresh()->verification_status);
        $this->assertSame(['reopened', 'session_removed'], AttendanceCorrection::where('attendance_day_id', $day->id)->orderBy('id')->pluck('action')->all());
        $this->assertDatabaseHas('attendance_corrections', [
            'attendance_day_id' => $day->id,
            'actor_id' => $hrManager->id,
            'action' => 'session_removed',
            'reason' => 'Removing the incorrect session',
        ]);
    }

    private function createEmployee(array $overrides = []): Employee
    {
        $department = Department::create(['name' => 'Department '.uniqid()]);
        $designation = Designation::create(['department_id' => $department->id, 'name' => 'Position '.uniqid()]);

        return Employee::create(array_merge([
            'employee_code' => 'EMP-'.strtoupper(bin2hex(random_bytes(4))),
            'first_name' => 'Test',
            'last_name' => 'Employee',
            'phone' => '01700000000',
            'joining_date' => '2025-01-01',
            'department_id' => $department->id,
            'designation_id' => $designation->id,
            'monthly_salary' => 30000,
            'employment_type' => 'regular',
            'status' => 'active',
        ], $overrides));
    }
}
