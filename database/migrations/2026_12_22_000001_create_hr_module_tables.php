<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createTableIfMissing('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $this->createTableIfMissing('designations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['department_id', 'name']);
        });

        $this->createTableIfMissing('employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_code')->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('gender')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('email')->nullable()->unique();
            $table->string('phone');
            $table->string('nid_number')->nullable()->unique();
            $table->text('address')->nullable();
            $table->date('joining_date');
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->foreignId('designation_id')->constrained()->restrictOnDelete();
            $table->decimal('monthly_salary', 12, 2)->default(0);
            $table->decimal('overtime_hourly_rate', 10, 2)->nullable();
            $table->string('bank_account')->nullable();
            $table->string('emergency_contact')->nullable();
            $table->string('employment_type')->default('regular');
            $table->string('status')->default('active');
            $table->timestamps();
            $table->index(['status', 'joining_date']);
        });

        $this->createTableIfMissing('site_workers', function (Blueprint $table) {
            $table->id();
            $table->string('worker_code')->unique();
            $table->string('name');
            $table->string('contractor_name')->nullable();
            $table->string('phone');
            $table->string('nid_number')->nullable();
            $table->date('joining_date')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
            $table->index(['status', 'contractor_name']);
        });

        $this->createTableIfMissing('employee_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->cascadeOnDelete();
            $table->foreignId('site_id')->nullable()->constrained('sites')->cascadeOnDelete();
            $table->string('assignment_role')->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['employee_id', 'starts_on', 'ends_on']);
            $table->index(['project_id', 'site_id']);
        });

        $this->createTableIfMissing('worker_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_worker_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->cascadeOnDelete();
            $table->foreignId('site_id')->nullable()->constrained('sites')->cascadeOnDelete();
            $table->string('assignment_role')->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['site_worker_id', 'starts_on', 'ends_on']);
            $table->index(['project_id', 'site_id']);
        });

        $this->createTableIfMissing('site_manager_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['site_id', 'starts_on', 'ends_on']);
            $table->index(['user_id', 'starts_on', 'ends_on']);
        });

        $this->createTableIfMissing('work_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('location_type');
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->time('shift_starts_at');
            $table->time('shift_ends_at');
            $table->unsignedSmallInteger('break_minutes')->default(60);
            $table->decimal('standard_daily_hours', 4, 2)->default(8);
            $table->unsignedSmallInteger('late_grace_minutes')->default(15);
            $table->unsignedSmallInteger('early_grace_minutes')->default(15);
            $table->unsignedSmallInteger('overtime_threshold_minutes')->default(0);
            $table->unsignedSmallInteger('overtime_rounding_minutes')->default(0);
            $table->decimal('regular_overtime_multiplier', 5, 2)->default(2);
            $table->decimal('weekly_holiday_overtime_multiplier', 5, 2)->default(2);
            $table->decimal('public_holiday_overtime_multiplier', 5, 2)->default(2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['location_type', 'effective_from', 'effective_until'], 'ws_location_effective_idx');
        });

        $this->ensureIndex('work_schedules', ['location_type', 'effective_from', 'effective_until'], 'ws_location_effective_idx');

        $this->createTableIfMissing('work_schedule_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_schedule_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->boolean('is_working')->default(true);
            $table->timestamps();
            $table->unique(['work_schedule_id', 'weekday']);
        });

        $this->createTableIfMissing('employee_schedule_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_schedule_id')->constrained()->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'starts_on', 'ends_on'], 'employee_schedule_effective_idx');
        });
        $this->ensureIndex('employee_schedule_assignments', ['employee_id', 'starts_on', 'ends_on'], 'employee_schedule_effective_idx');

        $this->createTableIfMissing('worker_schedule_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_worker_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_schedule_id')->constrained()->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->timestamps();
            $table->index(['site_worker_id', 'starts_on', 'ends_on'], 'worker_schedule_effective_idx');
        });
        $this->ensureIndex('worker_schedule_assignments', ['site_worker_id', 'starts_on', 'ends_on'], 'worker_schedule_effective_idx');

        $this->createTableIfMissing('company_holidays', function (Blueprint $table) {
            $table->id();
            $table->date('holiday_date')->unique();
            $table->string('name');
            $table->timestamps();
        });

        $this->createTableIfMissing('attendance_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('site_worker_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('work_schedule_id')->constrained()->restrictOnDelete();
            $table->date('work_date');
            $table->unsignedSmallInteger('revision')->default(1);
            $table->string('status')->default('absent');
            $table->boolean('is_late')->default(false);
            $table->boolean('is_early_leave')->default(false);
            $table->unsignedInteger('worked_minutes')->default(0);
            $table->unsignedInteger('overtime_minutes')->default(0);
            $table->string('verification_status')->default('unverified');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'work_date']);
            $table->unique(['site_worker_id', 'work_date']);
            $table->index(['work_date', 'verification_status']);
        });

        $this->createTableIfMissing('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_day_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('ended_at');
            $table->unsignedSmallInteger('break_minutes')->default(0);
            $table->unsignedInteger('worked_minutes');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->index(['attendance_day_id', 'started_at']);
        });

        $this->createTableIfMissing('attendance_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_day_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('revision')->default(1);
            $table->string('decision')->default('approved');
            $table->text('remarks')->nullable();
            $table->timestamp('decided_at');
            $table->timestamps();
            $table->index(['attendance_day_id', 'revision', 'reviewer_id']);
        });

        $this->createTableIfMissing('attendance_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_day_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->text('reason');
            $table->json('before_state');
            $table->json('after_state')->nullable();
            $table->timestamps();
            $table->index(['attendance_day_id', 'created_at']);
        });

        $this->createTableIfMissing('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->decimal('annual_quota_days', 6, 2)->nullable();
            $table->boolean('carry_forward_enabled')->default(false);
            $table->decimal('max_carry_forward_days', 6, 2)->nullable();
            $table->boolean('allow_negative_balance')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        foreach ([
            ['name' => 'Annual Leave', 'code' => 'annual'],
            ['name' => 'Sick Leave', 'code' => 'sick'],
            ['name' => 'Casual Leave', 'code' => 'casual'],
            ['name' => 'Other Leave', 'code' => 'other'],
        ] as $leaveType) {
            DB::table('leave_types')->insertOrIgnore(array_merge($leaveType, [
                'annual_quota_days' => null,
                'carry_forward_enabled' => false,
                'max_carry_forward_days' => null,
                'allow_negative_balance' => false,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }

        $this->createTableIfMissing('leave_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->decimal('allocated_days', 6, 2);
            $table->decimal('carried_forward_days', 6, 2)->default(0);
            $table->foreignId('configured_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['employee_id', 'leave_type_id', 'year']);
        });

        $this->createTableIfMissing('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained()->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->decimal('requested_days', 6, 2);
            $table->text('reason');
            $table->string('status')->default('pending_hr_review');
            $table->boolean('requires_project_review')->default(false);
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['status', 'starts_on', 'ends_on']);
        });

        $this->createTableIfMissing('leave_required_approvers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leave_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('decision')->default('pending');
            $table->text('remarks')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->unique(['leave_request_id', 'user_id']);
        });

        $this->createTableIfMissing('leave_approval_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leave_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('stage');
            $table->string('decision');
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        $this->createTableIfMissing('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('period_year');
            $table->unsignedTinyInteger('period_month');
            $table->string('status')->default('draft');
            $table->foreignId('prepared_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['period_year', 'period_month']);
        });

        $this->createTableIfMissing('payroll_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->decimal('base_salary', 12, 2);
            $table->unsignedInteger('worked_days')->default(0);
            $table->unsignedInteger('overtime_minutes')->default(0);
            $table->decimal('overtime_amount', 12, 2)->default(0);
            $table->decimal('deductions', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2);
            $table->timestamps();
            $table->unique(['payroll_run_id', 'employee_id']);
        });

        $this->createTableIfMissing('payroll_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_line_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('paid_on');
            $table->string('reference')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('authorized_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['payroll_line_id', 'paid_on']);
        });

        $this->createTableIfMissing('payroll_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('event_type');
            $table->json('details')->nullable();
            $table->timestamps();
        });

        $this->createTableIfMissing('employee_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('document_type');
            $table->string('storage_path');
            $table->string('original_name');
            $table->string('mime_type');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        $this->createTableIfMissing('job_applications', function (Blueprint $table) {
            $table->id();
            $table->string('applicant_name');
            $table->string('position_applied_for');
            $table->string('email');
            $table->string('phone');
            $table->string('cv_storage_path')->nullable();
            $table->string('status')->default('applied');
            $table->text('notes')->nullable();
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['status', 'position_applied_for']);
        });

        $this->createTableIfMissing('trainings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('provider')->nullable();
            $table->string('category')->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->boolean('mandatory')->default(false);
            $table->text('description')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        $this->createTableIfMissing('training_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('site_worker_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('status')->default('scheduled');
            $table->date('completed_on')->nullable();
            $table->date('certificate_expires_on')->nullable();
            $table->string('certificate_path')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'site_worker_id']);
            $table->unique(['training_id', 'employee_id']);
            $table->unique(['training_id', 'site_worker_id']);
        });

        $this->createTableIfMissing('safety_training_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('site_worker_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('training_title');
            $table->date('trained_on');
            $table->date('expires_on')->nullable();
            $table->string('provider')->nullable();
            $table->string('result')->default('completed');
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['trained_on', 'expires_on']);
        });

        $now = now();
        foreach ([
            [
                'name' => 'Office Schedule',
                'location_type' => 'office',
                'shift_starts_at' => '09:00:00',
                'shift_ends_at' => '18:00:00',
                'working_days' => [0, 1, 2, 3, 4],
            ],
            [
                'name' => 'Construction Site Schedule',
                'location_type' => 'site',
                'shift_starts_at' => '08:00:00',
                'shift_ends_at' => '17:00:00',
                'working_days' => [0, 1, 2, 3, 4, 6],
            ],
        ] as $scheduleData) {
            $workingDays = $scheduleData['working_days'];
            unset($scheduleData['working_days']);

            $schedule = DB::table('work_schedules')
                ->where('name', $scheduleData['name'])
                ->where('location_type', $scheduleData['location_type'])
                ->where('effective_from', '2000-01-01')
                ->first();
            $scheduleId = $schedule?->id ?? DB::table('work_schedules')->insertGetId(array_merge($scheduleData, [
                'effective_from' => '2000-01-01',
                'break_minutes' => 60,
                'standard_daily_hours' => 8,
                'late_grace_minutes' => 15,
                'early_grace_minutes' => 15,
                'overtime_threshold_minutes' => 0,
                'overtime_rounding_minutes' => 0,
                'regular_overtime_multiplier' => 2,
                'weekly_holiday_overtime_multiplier' => 2,
                'public_holiday_overtime_multiplier' => 2,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]));

            foreach (range(0, 6) as $weekday) {
                DB::table('work_schedule_days')->insertOrIgnore([
                    'work_schedule_id' => $scheduleId,
                    'weekday' => $weekday,
                    'is_working' => in_array($weekday, $workingDays, true),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('safety_training_records');
        Schema::dropIfExists('training_records');
        Schema::dropIfExists('trainings');
        Schema::dropIfExists('job_applications');
        Schema::dropIfExists('employee_documents');
        Schema::dropIfExists('payroll_events');
        Schema::dropIfExists('payroll_payments');
        Schema::dropIfExists('payroll_lines');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('leave_approval_events');
        Schema::dropIfExists('leave_required_approvers');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('leave_entitlements');
        Schema::dropIfExists('leave_types');
        Schema::dropIfExists('attendance_sessions');
        Schema::dropIfExists('attendance_corrections');
        Schema::dropIfExists('attendance_reviews');
        Schema::dropIfExists('attendance_days');
        Schema::dropIfExists('company_holidays');
        Schema::dropIfExists('worker_schedule_assignments');
        Schema::dropIfExists('employee_schedule_assignments');
        Schema::dropIfExists('work_schedule_days');
        Schema::dropIfExists('work_schedules');
        Schema::dropIfExists('site_manager_assignments');
        Schema::dropIfExists('worker_assignments');
        Schema::dropIfExists('employee_assignments');
        Schema::dropIfExists('site_workers');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('designations');
        Schema::dropIfExists('departments');
    }

    private function createTableIfMissing(string $name, \Closure $definition): void
    {
        if (!Schema::hasTable($name)) {
            Schema::create($name, $definition);
        }
    }

    private function ensureIndex(string $tableName, array $columns, string $indexName): void
    {
        if (collect(Schema::getIndexes($tableName))->contains(fn (array $index) => $index['name'] === $indexName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName) {
            $table->index($columns, $indexName);
        });
    }
};
