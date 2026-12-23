<?php

namespace App\Http\Controllers;

use App\Models\AttendanceDay;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceSession;
use App\Models\Employee;
use App\Models\EmployeeAssignment;
use App\Models\EmployeeScheduleAssignment;
use App\Models\Projects;
use App\Models\SiteManagerAssignment;
use App\Models\SiteWorker;
use App\Models\Sites;
use App\Models\WorkSchedule;
use App\Models\WorkerAssignment;
use App\Models\WorkerScheduleAssignment;
use App\Services\AttendanceCalculator;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $query = AttendanceDay::with(['employee', 'worker', 'schedule', 'sessions.project', 'sessions.site'])
            ->when($request->user()->can('attendance-correct'), fn ($builder) => $builder->with('corrections.actor'))
            ->when($request->filled('work_date'), fn ($builder) => $builder->whereDate('work_date', $request->input('work_date')))
            ->when($request->filled('status'), fn ($builder) => $builder->where('status', $request->input('status')))
            ->when($request->filled('employee_id'), fn ($builder) => $builder->where('employee_id', $request->integer('employee_id')));

        if (!$request->user()->can('attendance-edit')) {
            $this->applyManagerScope($query, $request->user()->id);
        }

        $attendanceDays = $query->latest('work_date')->paginate(30)->withQueryString();
        if (!$request->user()->can('attendance-edit')) {
            foreach ($attendanceDays as $day) {
                $day->setRelation('sessions', $day->sessions->filter(
                    fn (AttendanceSession $session) => $this->managesSession($request->user()->id, $session, $day->work_date)
                )->values());
            }
        }

        return view('hr.attendance.index', [
            'attendanceDays' => $attendanceDays,
            'employees' => Employee::where('status', 'active')->orderBy('first_name')->get(),
            'workers' => SiteWorker::where('status', 'active')->orderBy('name')->get(),
            'projects' => Projects::orderBy('project_name')->get(),
            'sites' => Sites::orderBy('project_name')->get(),
            'attendanceDate' => CarbonImmutable::now(config('attendance.timezone'))->toDateString(),
        ]);
    }

    public function store(Request $request, AttendanceCalculator $calculator): RedirectResponse
    {
        if ($request->input('attendance_mode') === 'clock_in') {
            return $this->startEmployeeAttendance($request, $calculator);
        }

        $validated = $request->validate([
            'attendance_mode' => ['sometimes', Rule::in(['manual', 'clock_in'])],
            'person_type' => ['required', Rule::in(['employee', 'worker'])],
            'person_id' => ['required', 'integer'],
            'work_date' => ['required', 'date'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'site_id' => ['nullable', 'exists:sites,id'],
            'started_at' => ['required', 'date'],
            'ended_at' => ['required', 'date', 'after:started_at'],
            'break_minutes' => ['required', 'integer', 'min:0', 'max:480'],
            'remarks' => ['nullable', 'string'],
        ]);

        if (!empty($validated['project_id']) && !empty($validated['site_id'])) {
            return back()->withErrors(['project_id' => 'A session can belong to one project or site, not both.'])->withInput();
        }

        $timezone = config('attendance.timezone');
        $workDate = CarbonImmutable::parse($validated['work_date'], $timezone);
        if ($workDate->toDateString() > CarbonImmutable::now($timezone)->toDateString()) {
            return back()->withErrors(['work_date' => 'Attendance cannot be recorded for a future date.'])->withInput();
        }
        $startedAt = CarbonImmutable::parse($validated['started_at'], $timezone);
        $endedAt = CarbonImmutable::parse($validated['ended_at'], $timezone);
        if ($startedAt->toDateString() !== $workDate->toDateString() || $endedAt->toDateString() !== $workDate->toDateString()) {
            return back()->withErrors(['started_at' => 'Attendance sessions must start and finish on the selected work date.'])->withInput();
        }

        $person = $validated['person_type'] === 'employee'
            ? Employee::whereKey($validated['person_id'])->where('status', 'active')->first()
            : SiteWorker::whereKey($validated['person_id'])->where('status', 'active')->first();
        if (!$person) {
            return back()->withErrors(['person_id' => 'Select an active employee or site worker.'])->withInput();
        }

        $scheduleAssignment = $this->scheduleAssignment($validated['person_type'], $person->id, $workDate);
        if (!$scheduleAssignment) {
            return back()->withErrors(['person_id' => 'Assign an effective work schedule before recording attendance.'])->withInput();
        }
        $schedule = WorkSchedule::with('days')->findOrFail($scheduleAssignment->work_schedule_id);
        if (
            !$schedule->is_active
            || $workDate->toDateString() < $schedule->effective_from->toDateString()
            || ($schedule->effective_until && $workDate->toDateString() > $schedule->effective_until->toDateString())
        ) {
            return back()->withErrors(['work_date' => 'The assigned schedule is not effective on this work date.'])->withInput();
        }

        $projectId = $validated['project_id'] ?? null;
        $siteId = $validated['site_id'] ?? null;
        if ($validated['person_type'] === 'worker' && $schedule->location_type !== 'site') {
            return back()->withErrors(['person_id' => 'Contractor workers must be assigned a site schedule.'])->withInput();
        }
        if ($projectId || $siteId) {
            $assigned = $this->isAssignedToTarget($validated['person_type'], $person->id, $projectId, $siteId, $workDate);
            if (!$assigned || $schedule->location_type !== 'site') {
                return back()->withErrors(['project_id' => 'The person must have an active assignment to the selected project or site and use a site schedule.'])->withInput();
            }
        } elseif ($schedule->location_type !== 'office') {
            return back()->withErrors(['project_id' => 'A site schedule session must be linked to an assigned project or site.'])->withInput();
        }

        $durationMinutes = $startedAt->diffInMinutes($endedAt);
        if ($validated['break_minutes'] > $durationMinutes) {
            return back()->withErrors(['break_minutes' => 'The break cannot exceed the session duration.'])->withInput();
        }

        $identity = $validated['person_type'] === 'employee'
            ? ['employee_id' => $person->id, 'site_worker_id' => null]
            : ['employee_id' => null, 'site_worker_id' => $person->id];

        $dayQuery = AttendanceDay::query()->whereDate('work_date', $workDate->toDateString());
        foreach ($identity as $column => $value) {
            $dayQuery = $value === null
                ? $dayQuery->whereNull($column)
                : $dayQuery->where($column, $value);
        }
        $day = $dayQuery->first() ?? new AttendanceDay(array_merge($identity, [
            'work_date' => $workDate->toDateString(),
        ]));
        if ($day->exists && $day->verification_status === 'verified') {
            return back()->withErrors(['attendance' => 'Verified attendance is locked; an HR Manager must correct it through the attendance correction workflow.'])->withInput();
        }
        if ($day->exists && $day->work_schedule_id !== $schedule->id) {
            return back()->withErrors(['attendance' => 'A person can have only one effective schedule for a work date.'])->withInput();
        }

        $overlap = $day->exists && $day->sessions()->where(function ($query) use ($startedAt, $endedAt) {
            $query->whereNull('ended_at')
                ->orWhere(function ($query) use ($startedAt, $endedAt) {
                    $query->where('started_at', '<', $endedAt->toDateTimeString())
                        ->where('ended_at', '>', $startedAt->toDateTimeString());
                });
        })->exists();
        if ($overlap) {
            return back()->withErrors(['started_at' => 'Attendance sessions for the same person cannot overlap.'])->withInput();
        }

        DB::transaction(function () use ($day, $identity, $workDate, $schedule, $startedAt, $endedAt, $validated, $request, $projectId, $siteId, $calculator) {
            if ($day->exists && ($day->sessions()->exists() || DB::table('attendance_reviews')->where('attendance_day_id', $day->id)->exists())) {
                $day->revision++;
            }
            $day->fill(array_merge($identity, [
                'work_schedule_id' => $schedule->id,
                'work_date' => $workDate->toDateString(),
            ]));
            $day->save();
            $day->sessions()->create([
                'project_id' => $projectId,
                'site_id' => $siteId,
                'started_at' => $startedAt->toDateTimeString(),
                'ended_at' => $endedAt->toDateTimeString(),
                'break_minutes' => $validated['break_minutes'],
                'worked_minutes' => max(0, $startedAt->diffInMinutes($endedAt) - $validated['break_minutes']),
                'recorded_by' => $request->user()->id,
                'remarks' => $validated['remarks'] ?? null,
            ]);

            $day->load('sessions');
            $summary = $calculator->summarize($schedule, $workDate, $day->sessions);
            $day->update(array_merge($summary, [
                'verification_status' => $this->requiredManagerIds($day)->isNotEmpty() ? 'pending_project_review' : 'unverified',
            ]));
        });

        return back()->with('success', 'Attendance session recorded.');
    }

    private function startEmployeeAttendance(Request $request, AttendanceCalculator $calculator): RedirectResponse
    {
        $timezone = config('attendance.timezone');
        $now = CarbonImmutable::now($timezone);
        $validated = $request->validate([
            'attendance_mode' => ['required', Rule::in(['clock_in'])],
            'person_type' => ['required', Rule::in(['employee'])],
            'person_id' => ['required', 'integer'],
            'work_date' => ['required', 'date', Rule::in([$now->toDateString()])],
            'project_id' => ['nullable', 'exists:projects,id'],
            'site_id' => ['nullable', 'exists:sites,id'],
            'remarks' => ['nullable', 'string'],
        ]);

        if (!empty($validated['project_id']) && !empty($validated['site_id'])) {
            return back()->withErrors(['project_id' => 'A session can belong to one project or site, not both.'])->withInput();
        }

        $employee = Employee::whereKey($validated['person_id'])
            ->where('status', 'active')
            ->first();
        if (!$employee) {
            return back()->withErrors(['person_id' => 'Select an active employee.'])->withInput();
        }

        $workDate = $now->startOfDay();
        $scheduleAssignment = $this->scheduleAssignment('employee', $employee->id, $workDate);
        if (!$scheduleAssignment) {
            return back()->withErrors(['person_id' => 'Assign an effective work schedule before starting attendance.'])->withInput();
        }
        $schedule = WorkSchedule::with('days')->findOrFail($scheduleAssignment->work_schedule_id);
        if (
            !$schedule->is_active
            || $workDate->toDateString() < $schedule->effective_from->toDateString()
            || ($schedule->effective_until && $workDate->toDateString() > $schedule->effective_until->toDateString())
        ) {
            return back()->withErrors(['work_date' => 'The assigned schedule is not effective today.'])->withInput();
        }

        $projectId = $validated['project_id'] ?? null;
        $siteId = $validated['site_id'] ?? null;
        if ($projectId || $siteId) {
            $assigned = $this->isAssignedToTarget('employee', $employee->id, $projectId, $siteId, $workDate);
            if (!$assigned || $schedule->location_type !== 'site') {
                return back()->withErrors(['project_id' => 'The employee must have an active assignment to the selected project or site and use a site schedule.'])->withInput();
            }
        } elseif ($schedule->location_type !== 'office') {
            return back()->withErrors(['project_id' => 'A site schedule session must be linked to an assigned project or site.'])->withInput();
        }

        $shiftEnd = CarbonImmutable::parse(
            $workDate->toDateString().' '.$schedule->shift_ends_at,
            $timezone
        );
        if (!$now->lt($shiftEnd)) {
            return back()->withErrors(['attendance' => 'The assigned shift has already ended for today.'])->withInput();
        }

        DB::transaction(function () use ($employee, $workDate, $now, $shiftEnd, $schedule, $projectId, $siteId, $validated, $request, $calculator) {
            $lockedEmployee = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            if ($lockedEmployee->status !== 'active') {
                throw ValidationException::withMessages(['person_id' => 'Select an active employee.']);
            }

            $hasOpenSession = AttendanceSession::whereNull('ended_at')
                ->whereHas('attendanceDay', fn ($query) => $query->where('employee_id', $lockedEmployee->id))
                ->exists();
            if ($hasOpenSession) {
                throw ValidationException::withMessages(['attendance' => 'This employee already has an attendance session in progress.']);
            }

            $day = AttendanceDay::where('employee_id', $lockedEmployee->id)
                ->whereDate('work_date', $workDate->toDateString())
                ->lockForUpdate()
                ->first();
            if ($day && $day->verification_status === 'verified') {
                throw ValidationException::withMessages(['attendance' => 'Verified attendance is locked; an HR Manager must correct it through the attendance correction workflow.']);
            }
            if ($day && $day->work_schedule_id !== $schedule->id) {
                throw ValidationException::withMessages(['attendance' => 'A person can have only one effective schedule for a work date.']);
            }
            if ($day && $day->sessions()
                ->where('started_at', '<', $shiftEnd->toDateTimeString())
                ->where(fn ($query) => $query->whereNull('ended_at')->orWhere('ended_at', '>', $now->toDateTimeString()))
                ->exists()) {
                throw ValidationException::withMessages(['attendance' => 'An attendance session already overlaps the remaining shift.']);
            }

            $day ??= new AttendanceDay();
            if ($day->exists && ($day->sessions()->exists() || DB::table('attendance_reviews')->where('attendance_day_id', $day->id)->exists())) {
                $day->revision++;
            }
            $day->fill([
                'employee_id' => $lockedEmployee->id,
                'site_worker_id' => null,
                'work_schedule_id' => $schedule->id,
                'work_date' => $workDate->toDateString(),
            ]);
            $day->save();
            $day->sessions()->create([
                'project_id' => $projectId,
                'site_id' => $siteId,
                'started_at' => $now->toDateTimeString(),
                'ended_at' => null,
                'break_minutes' => $schedule->break_minutes,
                'worked_minutes' => 0,
                'recorded_by' => $request->user()->id,
                'remarks' => $validated['remarks'] ?? null,
            ]);

            $day->load('sessions');
            $summary = $calculator->summarize($schedule, $workDate, $day->sessions);
            $day->update(array_merge($summary, [
                'verification_status' => $this->requiredManagerIds($day)->isNotEmpty() ? 'pending_project_review' : 'unverified',
            ]));
        });

        return back()->with('success', 'Attendance started at '.$now->format('H:i').'. It will close automatically at '.$shiftEnd->format('H:i').'.');
    }

    public function verify(Request $request, AttendanceDay $attendanceDay): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'remarks' => ['nullable', 'string'],
        ]);

        if ($attendanceDay->sessions()->whereNull('ended_at')->exists()) {
            return back()->withErrors(['attendance' => 'Attendance cannot be reviewed while a session is in progress.']);
        }

        if ($request->user()->can('attendance-edit')) {
            $attendanceDay->update([
                'verification_status' => $validated['decision'] === 'approved' ? 'verified' : 'rejected',
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'remarks' => $validated['remarks'] ?? $attendanceDay->remarks,
            ]);

            return back()->with('success', 'Attendance decision recorded.');
        }

        $requiredManagers = $this->requiredManagerIds($attendanceDay);
        abort_unless($requiredManagers->contains($request->user()->id), 403, 'You are not assigned to verify this attendance record.');

        DB::transaction(function () use ($attendanceDay, $request, $validated, $requiredManagers) {
            DB::table('attendance_reviews')->insert([
                'attendance_day_id' => $attendanceDay->id,
                'reviewer_id' => $request->user()->id,
                'revision' => $attendanceDay->revision,
                'decision' => $validated['decision'],
                'remarks' => $validated['remarks'] ?? null,
                'decided_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $latestReviews = DB::table('attendance_reviews')
                ->where('attendance_day_id', $attendanceDay->id)
                ->where('revision', $attendanceDay->revision)
                ->orderBy('id')
                ->get()
                ->groupBy('reviewer_id')
                ->map(fn ($reviews) => $reviews->last());
            $hasRejection = $latestReviews->contains(
                fn ($review) => $requiredManagers->contains((int) $review->reviewer_id) && $review->decision === 'rejected'
            );
            $approvedCount = $latestReviews->filter(
                fn ($review) => $requiredManagers->contains((int) $review->reviewer_id) && $review->decision === 'approved'
            )->count();
            $allApproved = !$hasRejection && $approvedCount === $requiredManagers->count();

            $attendanceDay->update([
                'verification_status' => $hasRejection ? 'rejected' : ($allApproved ? 'verified' : 'pending_project_review'),
                'verified_by' => $allApproved ? $request->user()->id : null,
                'verified_at' => $allApproved ? now() : null,
                'remarks' => $validated['remarks'] ?? $attendanceDay->remarks,
            ]);
        });

        return back()->with('success', 'Attendance review recorded.');
    }

    public function reopen(Request $request, AttendanceDay $attendanceDay): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $attendanceDay, $validated) {
            $day = AttendanceDay::whereKey($attendanceDay->id)->lockForUpdate()->firstOrFail();
            abort_unless($day->verification_status === 'verified', 422, 'Only verified attendance can be reopened.');

            $before = [
                'revision' => $day->revision,
                'status' => $day->status,
                'verification_status' => $day->verification_status,
                'verified_by' => $day->verified_by,
                'verified_at' => $day->verified_at?->toISOString(),
                'remarks' => $day->remarks,
                'sessions' => $day->sessions()->get()->toArray(),
            ];
            $day->update([
                'revision' => $day->revision + 1,
                'verification_status' => 'unverified',
                'verified_by' => null,
                'verified_at' => null,
            ]);

            AttendanceCorrection::create([
                'attendance_day_id' => $day->id,
                'actor_id' => $request->user()->id,
                'action' => 'reopened',
                'reason' => $validated['reason'],
                'before_state' => $before,
                'after_state' => [
                    'revision' => $day->revision,
                    'verification_status' => $day->verification_status,
                ],
            ]);
        });

        return back()->with('success', 'Attendance reopened for correction. Remove incorrect sessions or record corrected sessions, then verify it again.');
    }

    public function destroySession(Request $request, AttendanceSession $attendanceSession, AttendanceCalculator $calculator): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $attendanceSession, $calculator, $validated) {
            $day = AttendanceDay::whereKey($attendanceSession->attendance_day_id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($day->verification_status !== 'verified', 422, 'Reopen verified attendance before removing a session.');

            $session = AttendanceSession::whereKey($attendanceSession->id)
                ->where('attendance_day_id', $day->id)
                ->firstOrFail();
            $before = $session->toArray();
            $session->delete();

            $day->update(['revision' => $day->revision + 1]);
            $day->load(['schedule.days', 'sessions']);
            $summary = $calculator->summarize($day->schedule, CarbonImmutable::parse($day->work_date), $day->sessions);
            $day->update(array_merge($summary, [
                'verification_status' => 'unverified',
                'verified_by' => null,
                'verified_at' => null,
            ]));

            AttendanceCorrection::create([
                'attendance_day_id' => $day->id,
                'actor_id' => $request->user()->id,
                'action' => 'session_removed',
                'reason' => $validated['reason'],
                'before_state' => ['session' => $before],
                'after_state' => [
                    'revision' => $day->revision,
                    'status' => $day->status,
                    'worked_minutes' => $day->worked_minutes,
                    'overtime_minutes' => $day->overtime_minutes,
                    'session_count' => $day->sessions->count(),
                ],
            ]);
        });

        return back()->with('success', 'Attendance session removed and the daily summary recalculated.');
    }

    private function scheduleAssignment(string $personType, int $personId, CarbonImmutable $date): EmployeeScheduleAssignment|WorkerScheduleAssignment|null
    {
        $model = $personType === 'employee' ? EmployeeScheduleAssignment::class : WorkerScheduleAssignment::class;
        $key = $personType === 'employee' ? 'employee_id' : 'site_worker_id';

        return $model::where($key, $personId)
            ->whereDate('starts_on', '<=', $date->toDateString())
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $date->toDateString()))
            ->first();
    }

    private function isAssignedToTarget(string $personType, int $personId, ?int $projectId, ?int $siteId, CarbonImmutable $date): bool
    {
        $model = $personType === 'employee' ? EmployeeAssignment::class : WorkerAssignment::class;
        $key = $personType === 'employee' ? 'employee_id' : 'site_worker_id';
        $targetKey = $projectId ? 'project_id' : 'site_id';
        $targetId = $projectId ?? $siteId;

        return $model::where($key, $personId)
            ->where($targetKey, $targetId)
            ->whereDate('starts_on', '<=', $date->toDateString())
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $date->toDateString()))
            ->exists();
    }

    private function requiredManagerIds(AttendanceDay $day): \Illuminate\Support\Collection
    {
        $managers = collect();
        $sessions = $day->sessions()->get();
        foreach ($sessions as $session) {
            if ($session->project_id) {
                $managerId = Projects::whereKey($session->project_id)->value('project_manager_id');
                if ($managerId) {
                    $managers->push((int) $managerId);
                }
            }

            if ($session->site_id) {
                $managers = $managers->merge(SiteManagerAssignment::query()
                    ->where('site_id', $session->site_id)
                    ->whereDate('starts_on', '<=', $day->work_date->toDateString())
                    ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $day->work_date->toDateString()))
                    ->pluck('user_id')
                    ->map(fn ($id) => (int) $id));
            }
        }

        if ($sessions->isEmpty()) {
            $assignmentModel = $day->employee_id ? EmployeeAssignment::class : WorkerAssignment::class;
            $personKey = $day->employee_id ? 'employee_id' : 'site_worker_id';
            $personId = $day->employee_id ?? $day->site_worker_id;
            $assignments = $assignmentModel::where($personKey, $personId)
                ->whereDate('starts_on', '<=', $day->work_date->toDateString())
                ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $day->work_date->toDateString()))
                ->get();
            foreach ($assignments as $assignment) {
                if ($assignment->project_id) {
                    $managerId = Projects::whereKey($assignment->project_id)->value('project_manager_id');
                    if ($managerId) {
                        $managers->push((int) $managerId);
                    }
                }
                if ($assignment->site_id) {
                    $managers = $managers->merge(SiteManagerAssignment::query()
                        ->where('site_id', $assignment->site_id)
                        ->whereDate('starts_on', '<=', $day->work_date->toDateString())
                        ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $day->work_date->toDateString()))
                        ->pluck('user_id')
                        ->map(fn ($id) => (int) $id));
                }
            }
        }

        return $managers->unique()->values();
    }

    private function applyManagerScope($query, int $userId): void
    {
        $projectIds = Projects::query()->select('id')->where('project_manager_id', $userId);
        $siteIds = SiteManagerAssignment::query()
            ->select('site_id')
            ->where('user_id', $userId)
            ->whereColumn('starts_on', '<=', 'attendance_days.work_date')
            ->where(fn ($builder) => $builder->whereNull('ends_on')->orWhereColumn('ends_on', '>=', 'attendance_days.work_date'));

        $query->whereHas('schedule', fn ($schedule) => $schedule->where('location_type', 'site'))
            ->where(function ($builder) use ($userId, $projectIds, $siteIds) {
            foreach (['employee.assignments', 'worker.assignments'] as $relation) {
                $method = $relation === 'employee.assignments' ? 'whereHas' : 'orWhereHas';
                $builder->{$method}($relation, function ($assignments) use ($projectIds, $siteIds) {
                    $assignments->whereColumn('starts_on', '<=', 'attendance_days.work_date')
                        ->where(fn ($active) => $active->whereNull('ends_on')->orWhereColumn('ends_on', '>=', 'attendance_days.work_date'))
                        ->where(fn ($target) => $target->whereIn('project_id', $projectIds)->orWhereIn('site_id', $siteIds));
                });
            }
        });
    }

    private function managesSession(int $userId, AttendanceSession $session, CarbonInterface $workDate): bool
    {
        if ($session->project_id && (int) $session->project?->project_manager_id === $userId) {
            return true;
        }

        return $session->site_id !== null && SiteManagerAssignment::query()
            ->where('site_id', $session->site_id)
            ->where('user_id', $userId)
            ->whereDate('starts_on', '<=', $workDate->toDateString())
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $workDate->toDateString()))
            ->exists();
    }
}
