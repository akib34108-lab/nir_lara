<?php

namespace App\Console\Commands;

use App\Models\AttendanceDay;
use App\Models\EmployeeScheduleAssignment;
use App\Models\Projects;
use App\Models\SiteManagerAssignment;
use App\Models\WorkSchedule;
use App\Models\WorkerScheduleAssignment;
use App\Services\AttendanceCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class CloseAttendanceDay extends Command
{
    protected $signature = 'attendance:close-day {date?}';

    protected $description = 'Finalize attendance status and overtime for a completed work date';

    public function handle(AttendanceCalculator $calculator): int
    {
        $timezone = config('attendance.timezone');
        $date = CarbonImmutable::parse(
            $this->argument('date') ?: CarbonImmutable::now($timezone)->toDateString(),
            $timezone
        );
        $closed = 0;

        $employeeAssignments = EmployeeScheduleAssignment::with(['employee', 'schedule.days'])
            ->whereDate('starts_on', '<=', $date->toDateString())
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $date->toDateString()))
            ->get();

        foreach ($employeeAssignments as $assignment) {
            if ($assignment->employee->status !== 'active' || !$this->isScheduledWorkday($assignment->schedule, $date)) {
                continue;
            }
            $this->closeRecord($assignment->employee_id, null, $assignment->schedule, $date, $calculator);
            $closed++;
        }

        $workerAssignments = WorkerScheduleAssignment::with(['worker', 'schedule.days'])
            ->whereDate('starts_on', '<=', $date->toDateString())
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $date->toDateString()))
            ->get();

        foreach ($workerAssignments as $assignment) {
            if ($assignment->worker->status !== 'active' || !$this->isScheduledWorkday($assignment->schedule, $date)) {
                continue;
            }
            $this->closeRecord(null, $assignment->site_worker_id, $assignment->schedule, $date, $calculator);
            $closed++;
        }

        $this->info("Closed {$closed} scheduled attendance record(s) for {$date->toDateString()}.");

        return self::SUCCESS;
    }

    private function closeRecord(?int $employeeId, ?int $workerId, WorkSchedule $schedule, CarbonImmutable $date, AttendanceCalculator $calculator): void
    {
        $identity = ['employee_id' => $employeeId, 'site_worker_id' => $workerId, 'work_date' => $date->toDateString()];
        $day = AttendanceDay::firstOrCreate($identity, ['work_schedule_id' => $schedule->id]);
        if ($day->verification_status === 'verified') {
            return;
        }

        $day->load('sessions');
        $summary = $calculator->summarize($schedule, $date, $day->sessions);
        $hasManager = $this->hasAssignedManager($day, $date);
        $day->update(array_merge($summary, [
            'verification_status' => $hasManager ? 'pending_project_review' : 'unverified',
        ]));
    }

    private function isScheduledWorkday(WorkSchedule $schedule, CarbonImmutable $date): bool
    {
        if (
            !$schedule->is_active
            || $date->toDateString() < $schedule->effective_from->toDateString()
            || ($schedule->effective_until && $date->toDateString() > $schedule->effective_until->toDateString())
        ) {
            return false;
        }

        if (\Illuminate\Support\Facades\DB::table('company_holidays')->whereDate('holiday_date', $date->toDateString())->exists()) {
            return false;
        }

        return (bool) $schedule->days->firstWhere('weekday', $date->dayOfWeek)?->is_working;
    }

    private function hasAssignedManager(AttendanceDay $day, CarbonImmutable $date): bool
    {
        $projectIds = [];
        $siteIds = [];

        foreach ($day->sessions as $session) {
            if ($session->project_id) {
                $projectIds[] = $session->project_id;
            }
            if ($session->site_id) {
                $siteIds[] = $session->site_id;
            }
        }

        if (!$projectIds && !$siteIds) {
            $assignmentModel = $day->employee_id
                ? \App\Models\EmployeeAssignment::class
                : \App\Models\WorkerAssignment::class;
            $personKey = $day->employee_id ? 'employee_id' : 'site_worker_id';
            $personId = $day->employee_id ?? $day->site_worker_id;
            $assignments = $assignmentModel::where($personKey, $personId)
                ->whereDate('starts_on', '<=', $date->toDateString())
                ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $date->toDateString()))
                ->get();
            $projectIds = $assignments->pluck('project_id')->filter()->all();
            $siteIds = $assignments->pluck('site_id')->filter()->all();
        }

        return Projects::whereIn('id', array_unique($projectIds))->whereNotNull('project_manager_id')->exists()
            || SiteManagerAssignment::whereIn('site_id', array_unique($siteIds))
                ->whereDate('starts_on', '<=', $date->toDateString())
                ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $date->toDateString()))
                ->exists();
    }
}
