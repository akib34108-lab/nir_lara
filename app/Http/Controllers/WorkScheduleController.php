<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeScheduleAssignment;
use App\Models\SiteWorker;
use App\Models\WorkSchedule;
use App\Models\WorkScheduleDay;
use App\Models\WorkerScheduleAssignment;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorkScheduleController extends Controller
{
    public function index(): View
    {
        return view('hr.settings.index', [
            'schedules' => WorkSchedule::with('days')->orderBy('location_type')->orderByDesc('effective_from')->paginate(20, ['*'], 'schedules_page'),
            'employeeAssignments' => EmployeeScheduleAssignment::with(['employee', 'schedule'])->latest('starts_on')->paginate(20, ['*'], 'employee_assignments_page'),
            'workerAssignments' => WorkerScheduleAssignment::with(['worker', 'schedule'])->latest('starts_on')->paginate(20, ['*'], 'worker_assignments_page'),
            'employees' => Employee::where('status', 'active')->orderBy('first_name')->get(),
            'workers' => SiteWorker::where('status', 'active')->orderBy('name')->get(),
            'leaveTypes' => \App\Models\LeaveType::orderBy('name')->get(),
            'holidays' => DB::table('company_holidays')->orderBy('holiday_date')->paginate(20, ['*'], 'holidays_page'),
        ]);
    }

    public function create(): View
    {
        return view('hr.settings.work-schedules.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->scheduleRules());
        if (!$this->hasEnoughNetHours($validated)) {
            return back()->withErrors(['standard_daily_hours' => 'The shift duration after breaks must cover the configured standard hours.'])->withInput();
        }
        $days = array_map('intval', $validated['days']);
        unset($validated['days']);

        DB::transaction(function () use ($validated, $days) {
            $schedule = WorkSchedule::create($validated);
            $this->syncDays($schedule, $days);
        });

        return redirect()->route('work-schedules.index')->with('success', 'Work schedule created.');
    }

    public function update(Request $request, WorkSchedule $workSchedule): RedirectResponse
    {
        if (DB::table('attendance_days')->where('work_schedule_id', $workSchedule->id)->exists()) {
            return back()->withErrors(['work_schedule' => 'This schedule has attendance history. Create a new effective-dated schedule instead of changing it.']);
        }

        $validated = $request->validate($this->scheduleRules($workSchedule));
        if (!$this->hasEnoughNetHours($validated)) {
            return back()->withErrors(['standard_daily_hours' => 'The shift duration after breaks must cover the configured standard hours.'])->withInput();
        }
        $days = array_map('intval', $validated['days']);
        unset($validated['days']);

        DB::transaction(function () use ($workSchedule, $validated, $days) {
            $workSchedule->update($validated);
            $this->syncDays($workSchedule, $days);
        });

        return back()->with('success', 'Work schedule updated.');
    }

    public function assign(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'person_type' => ['required', Rule::in(['employee', 'worker'])],
            'person_id' => ['required', 'integer'],
            'work_schedule_id' => ['required', 'exists:work_schedules,id'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
        ]);

        $personExists = $validated['person_type'] === 'employee'
            ? Employee::whereKey($validated['person_id'])->where('status', 'active')->exists()
            : SiteWorker::whereKey($validated['person_id'])->where('status', 'active')->exists();
        $schedule = WorkSchedule::findOrFail($validated['work_schedule_id']);
        if (!$personExists || !$schedule->is_active || ($validated['person_type'] === 'worker' && $schedule->location_type !== 'site')) {
            return back()->withErrors(['schedule_assignment' => 'Select an active person and schedule.'])->withInput();
        }

        $model = $validated['person_type'] === 'employee'
            ? EmployeeScheduleAssignment::class
            : WorkerScheduleAssignment::class;
        $personKey = $validated['person_type'] === 'employee' ? 'employee_id' : 'site_worker_id';
        $overlap = $model::where($personKey, $validated['person_id'])
            ->whereDate('starts_on', '<=', $validated['ends_on'] ?? '9999-12-31')
            ->where(function ($query) use ($validated) {
                $query->whereNull('ends_on')
                    ->orWhereDate('ends_on', '>=', $validated['starts_on']);
            })
            ->exists();
        if ($overlap) {
            return back()->withErrors(['schedule_assignment' => 'This person already has an overlapping schedule assignment. End the previous assignment first.'])->withInput();
        }

        if (
            $validated['starts_on'] < $schedule->effective_from->toDateString()
            || ($schedule->effective_until && ($validated['ends_on'] === null || $validated['ends_on'] > $schedule->effective_until->toDateString()))
        ) {
            return back()->withErrors(['starts_on' => 'The assignment dates must fit within the schedule’s effective dates.'])->withInput();
        }

        $model::create([
            $personKey => $validated['person_id'],
            'work_schedule_id' => $schedule->id,
            'starts_on' => $validated['starts_on'],
            'ends_on' => $validated['ends_on'] ?? null,
        ]);

        return back()->with('success', 'Work schedule assigned.');
    }

    private function scheduleRules(?WorkSchedule $schedule = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'location_type' => ['required', Rule::in(['office', 'site'])],
            'effective_from' => ['required', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'shift_starts_at' => ['required', 'date_format:H:i'],
            'shift_ends_at' => ['required', 'date_format:H:i', 'after:shift_starts_at'],
            'break_minutes' => ['required', 'integer', 'min:0', 'max:480'],
            'standard_daily_hours' => ['required', 'numeric', 'gt:0', 'max:24'],
            'late_grace_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'early_grace_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'overtime_threshold_minutes' => ['required', 'integer', 'min:0', 'max:480'],
            'overtime_rounding_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'regular_overtime_multiplier' => ['required', 'numeric', 'min:0', 'max:10'],
            'weekly_holiday_overtime_multiplier' => ['required', 'numeric', 'min:0', 'max:10'],
            'public_holiday_overtime_multiplier' => ['required', 'numeric', 'min:0', 'max:10'],
            'is_active' => ['sometimes', 'boolean'],
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['required', 'integer', 'between:0,6', 'distinct'],
        ];
    }

    private function syncDays(WorkSchedule $schedule, array $workingDays): void
    {
        foreach (range(0, 6) as $weekday) {
            WorkScheduleDay::updateOrCreate(
                ['work_schedule_id' => $schedule->id, 'weekday' => $weekday],
                ['is_working' => in_array($weekday, $workingDays, true)]
            );
        }
    }

    private function hasEnoughNetHours(array $validated): bool
    {
        $startsAt = CarbonImmutable::createFromFormat('H:i', $validated['shift_starts_at']);
        $endsAt = CarbonImmutable::createFromFormat('H:i', $validated['shift_ends_at']);
        $shiftMinutes = $startsAt->diffInMinutes($endsAt);

        return $shiftMinutes - (int) $validated['break_minutes'] >= ((float) $validated['standard_daily_hours'] * 60);
    }
}
