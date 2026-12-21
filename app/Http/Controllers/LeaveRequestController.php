<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeAssignment;
use App\Models\LeaveApprovalEvent;
use App\Models\LeaveEntitlement;
use App\Models\LeaveRequest;
use App\Models\LeaveRequiredApprover;
use App\Models\LeaveType;
use App\Models\Projects;
use App\Models\SiteManagerAssignment;
use App\Models\Sites;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    public function index(Request $request): View
    {
        $query = LeaveRequest::with(['employee', 'leaveType', 'requiredApprovers.manager', 'events.actor'])
            ->latest();
        if (!$request->user()->can('leave-approve-hr') && !$request->user()->can('leave-override')) {
            $query->whereHas('requiredApprovers', fn ($approvers) => $approvers->where('user_id', $request->user()->id));
        }

        return view('hr.leave.index', [
            'leaveRequests' => $query->paginate(20),
            'employees' => Employee::where('status', 'active')->orderBy('first_name')->get(),
            'leaveTypes' => LeaveType::where('is_active', true)->orderBy('name')->get(),
            'entitlements' => DB::table('leave_entitlements')
                ->join('employees', 'employees.id', '=', 'leave_entitlements.employee_id')
                ->join('leave_types', 'leave_types.id', '=', 'leave_entitlements.leave_type_id')
                ->select('leave_entitlements.*', 'employees.first_name', 'employees.last_name', 'employees.employee_code', 'leave_types.name as leave_type_name')
                ->orderByDesc('year')
                ->paginate(20, ['*'], 'entitlements_page'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['required', 'string', 'max:5000'],
        ]);

        $start = CarbonImmutable::parse($validated['starts_on']);
        $end = CarbonImmutable::parse($validated['ends_on']);
        if ($start->year !== $end->year) {
            return back()->withErrors(['ends_on' => 'Submit separate leave requests when a request spans calendar years.'])->withInput();
        }

        $leaveType = LeaveType::whereKey($validated['leave_type_id'])->where('is_active', true)->firstOrFail();
        if ($leaveType->annual_quota_days === null) {
            return back()->withErrors(['leave_type_id' => 'Configure this leave policy before submitting a request.'])->withInput();
        }
        $entitlement = DB::table('leave_entitlements')
            ->where('employee_id', $validated['employee_id'])
            ->where('leave_type_id', $leaveType->id)
            ->where('year', $start->year)
            ->first();
        if (!$entitlement) {
            return back()->withErrors(['employee_id' => 'Configure this employee’s annual leave entitlement before submitting a request.'])->withInput();
        }

        $overlap = LeaveRequest::where('employee_id', $validated['employee_id'])
            ->whereNotIn('status', ['rejected'])
            ->whereDate('starts_on', '<=', $end->toDateString())
            ->whereDate('ends_on', '>=', $start->toDateString())
            ->exists();
        if ($overlap) {
            return back()->withErrors(['starts_on' => 'This employee already has a pending or approved leave request for overlapping dates.'])->withInput();
        }

        $requestedDays = $start->diffInDays($end) + 1;
        if (!$leaveType->allow_negative_balance && $this->reservedDays($validated['employee_id'], $leaveType->id, $start->year) + $requestedDays > (float) $entitlement->allocated_days + (float) $entitlement->carried_forward_days) {
            return back()->withErrors(['starts_on' => 'The requested calendar days exceed the employee’s configured leave balance.'])->withInput();
        }

        $employee = Employee::findOrFail($validated['employee_id']);
        $managerIds = $this->affectedManagerIds($employee, $start, $end);

        DB::transaction(function () use ($validated, $requestedDays, $managerIds, $request) {
            $leaveRequest = LeaveRequest::create([
                'employee_id' => $validated['employee_id'],
                'leave_type_id' => $validated['leave_type_id'],
                'starts_on' => $validated['starts_on'],
                'ends_on' => $validated['ends_on'],
                'requested_days' => $requestedDays,
                'reason' => $validated['reason'],
                'status' => $managerIds->isNotEmpty() ? 'pending_project_review' : 'pending_hr_review',
                'requires_project_review' => $managerIds->isNotEmpty(),
                'submitted_by' => $request->user()->id,
            ]);

            foreach ($managerIds as $managerId) {
                LeaveRequiredApprover::create([
                    'leave_request_id' => $leaveRequest->id,
                    'user_id' => $managerId,
                    'decision' => 'pending',
                ]);
            }

            LeaveApprovalEvent::create([
                'leave_request_id' => $leaveRequest->id,
                'actor_id' => $request->user()->id,
                'stage' => 'submission',
                'decision' => 'submitted',
                'remarks' => null,
            ]);
        });

        return back()->with('success', 'Leave request submitted for review.');
    }

    public function show(Request $request, LeaveRequest $leaveRequest): View
    {
        if (!$request->user()->can('leave-approve-hr') && !$request->user()->can('leave-override')) {
            abort_unless(
                $leaveRequest->requiredApprovers()->where('user_id', $request->user()->id)->exists(),
                403
            );
        }
        $leaveRequest->load(['employee', 'leaveType', 'requiredApprovers.manager', 'events.actor']);

        return view('hr.leave.show', compact('leaveRequest'));
    }

    public function projectDecision(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'remarks' => ['nullable', 'string', 'max:5000'],
        ]);
        abort_unless($leaveRequest->status === 'pending_project_review', 422, 'This leave request is not awaiting project review.');

        $requiredApprover = $leaveRequest->requiredApprovers()
            ->where('user_id', $request->user()->id)
            ->where('decision', 'pending')
            ->firstOrFail();

        DB::transaction(function () use ($leaveRequest, $requiredApprover, $request, $validated) {
            $requiredApprover->update([
                'decision' => $validated['decision'],
                'remarks' => $validated['remarks'] ?? null,
                'decided_at' => now(),
            ]);
            LeaveApprovalEvent::create([
                'leave_request_id' => $leaveRequest->id,
                'actor_id' => $request->user()->id,
                'stage' => 'project',
                'decision' => $validated['decision'],
                'remarks' => $validated['remarks'] ?? null,
            ]);

            if ($validated['decision'] === 'rejected') {
                $leaveRequest->update(['status' => 'rejected']);
                return;
            }

            $pending = $leaveRequest->requiredApprovers()->where('decision', 'pending')->exists();
            if (!$pending) {
                $leaveRequest->update(['status' => 'pending_hr_review']);
            }
        });

        return back()->with('success', 'Project review recorded.');
    }

    public function hrDecision(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'remarks' => ['nullable', 'string', 'max:5000'],
        ]);
        abort_unless($leaveRequest->status === 'pending_hr_review', 422, 'This leave request is not awaiting HR review.');

        DB::transaction(function () use ($leaveRequest, $request, $validated) {
            if ($validated['decision'] === 'approved') {
                $this->assertLeaveCanBeApproved($leaveRequest);
            }
            $leaveRequest->update(['status' => $validated['decision']]);
            LeaveApprovalEvent::create([
                'leave_request_id' => $leaveRequest->id,
                'actor_id' => $request->user()->id,
                'stage' => 'hr',
                'decision' => $validated['decision'],
                'remarks' => $validated['remarks'] ?? null,
            ]);
        });

        return back()->with('success', 'HR decision recorded.');
    }

    public function override(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'remarks' => ['required', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($leaveRequest, $request, $validated) {
            if ($validated['decision'] === 'approved') {
                $this->assertLeaveCanBeApproved($leaveRequest);
            }
            $leaveRequest->update(['status' => $validated['decision']]);
            LeaveApprovalEvent::create([
                'leave_request_id' => $leaveRequest->id,
                'actor_id' => $request->user()->id,
                'stage' => 'company_admin_override',
                'decision' => $validated['decision'],
                'remarks' => $validated['remarks'],
            ]);
        });

        return back()->with('success', 'Company Admin override recorded.');
    }

    public function saveEntitlement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'allocated_days' => ['required', 'numeric', 'min:0'],
            'carried_forward_days' => ['required', 'numeric', 'min:0'],
        ]);

        $leaveType = LeaveType::findOrFail($validated['leave_type_id']);
        if ($leaveType->annual_quota_days === null) {
            return back()->withErrors(['leave_type_id' => 'Configure the leave-type policy before creating employee entitlements.'])->withInput();
        }
        if (!$leaveType->carry_forward_enabled && (float) $validated['carried_forward_days'] > 0) {
            return back()->withErrors(['carried_forward_days' => 'This leave type does not allow carry-forward.'])->withInput();
        }
        if ($leaveType->max_carry_forward_days !== null && (float) $validated['carried_forward_days'] > (float) $leaveType->max_carry_forward_days) {
            return back()->withErrors(['carried_forward_days' => 'The carried-forward amount exceeds the configured policy limit.'])->withInput();
        }

        LeaveEntitlement::updateOrCreate(
            [
                'employee_id' => $validated['employee_id'],
                'leave_type_id' => $validated['leave_type_id'],
                'year' => $validated['year'],
            ],
            [
                'allocated_days' => $validated['allocated_days'],
                'carried_forward_days' => $validated['carried_forward_days'],
                'configured_by' => $request->user()->id,
            ]
        );

        return back()->with('success', 'Employee leave entitlement saved.');
    }

    private function assertLeaveCanBeApproved(LeaveRequest $leaveRequest): void
    {
        $leaveType = $leaveRequest->leaveType;
        if ($leaveType->annual_quota_days === null) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'leave_type_id' => 'Configure this leave policy before approving leave.',
            ]);
        }

        $year = $leaveRequest->starts_on->year;
        $entitlement = DB::table('leave_entitlements')
            ->where('employee_id', $leaveRequest->employee_id)
            ->where('leave_type_id', $leaveRequest->leave_type_id)
            ->where('year', $year)
            ->first();
        if (!$entitlement) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'employee_id' => 'Configure this employee’s annual leave entitlement before approving leave.',
            ]);
        }

        if (!$leaveType->allow_negative_balance) {
            $reserved = $this->reservedDays($leaveRequest->employee_id, $leaveRequest->leave_type_id, $year, $leaveRequest->id);
            if ($reserved + (float) $leaveRequest->requested_days > (float) $entitlement->allocated_days + (float) $entitlement->carried_forward_days) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'leave_request' => 'The employee’s available leave balance is no longer sufficient to approve this request.',
                ]);
            }
        }
    }

    private function reservedDays(int $employeeId, int $leaveTypeId, int $year, ?int $exceptRequestId = null): float
    {
        return (float) LeaveRequest::where('employee_id', $employeeId)
            ->where('leave_type_id', $leaveTypeId)
            ->whereYear('starts_on', $year)
            ->whereIn('status', ['pending_project_review', 'pending_hr_review', 'approved'])
            ->when($exceptRequestId, fn ($query) => $query->whereKeyNot($exceptRequestId))
            ->sum('requested_days');
    }

    private function affectedManagerIds(Employee $employee, CarbonImmutable $start, CarbonImmutable $end): \Illuminate\Support\Collection
    {
        $managerIds = collect();
        $hasSiteSchedule = $employee->scheduleAssignments()
            ->with('schedule')
            ->whereDate('starts_on', '<=', $end->toDateString())
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $start->toDateString()))
            ->get()
            ->contains(fn ($assignment) => $assignment->schedule?->location_type === 'site');
        if (!$hasSiteSchedule) {
            return $managerIds;
        }

        $assignments = $employee->assignments()
            ->whereDate('starts_on', '<=', $end->toDateString())
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $start->toDateString()))
            ->get();
        foreach ($assignments as $assignment) {
            if ($assignment->project_id) {
                $managerId = Projects::whereKey($assignment->project_id)->value('project_manager_id');
                if ($managerId) {
                    $managerIds->push((int) $managerId);
                }
            }
            if ($assignment->site_id) {
                $managerIds = $managerIds->merge(SiteManagerAssignment::query()
                    ->where('site_id', $assignment->site_id)
                    ->whereDate('starts_on', '<=', $end->toDateString())
                    ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $start->toDateString()))
                    ->pluck('user_id')
                    ->map(fn ($id) => (int) $id));
            }
        }

        return $managerIds->unique()->values();
    }
}
