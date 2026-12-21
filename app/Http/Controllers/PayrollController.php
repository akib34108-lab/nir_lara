<?php

namespace App\Http\Controllers;

use App\Models\AttendanceDay;
use App\Models\Employee;
use App\Models\PayrollLine;
use App\Models\PayrollRun;
use App\Services\PayrollCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function index(): View
    {
        return view('hr.payroll.index', [
            'payrollRuns' => PayrollRun::query()
                ->withCount('lines')
                ->withSum('lines', 'base_salary')
                ->withSum('lines', 'overtime_amount')
                ->withSum('lines', 'net_amount')
                ->latest('period_year')
                ->latest('period_month')
                ->paginate(20),
        ]);
    }

    public function store(Request $request, PayrollCalculator $calculator): RedirectResponse
    {
        $validated = $request->validate([
            'period_year' => ['required', 'integer', 'between:2000,2100'],
            'period_month' => ['required', 'integer', 'between:1,12'],
        ]);
        if (PayrollRun::where('period_year', $validated['period_year'])->where('period_month', $validated['period_month'])->exists()) {
            return back()->withErrors(['period_month' => 'A payroll run already exists for that month.'])->withInput();
        }

        $start = CarbonImmutable::create($validated['period_year'], $validated['period_month'], 1)->startOfMonth();
        $end = $start->endOfMonth();
        if ($end->gt(now())) {
            return back()->withErrors(['period_month' => 'Payroll can only be prepared for a completed month.'])->withInput();
        }

        $employees = Employee::where('status', 'active')
            ->whereDate('joining_date', '<=', $end->toDateString())
            ->orderBy('id')
            ->get();
        if ($employees->isEmpty()) {
            return back()->withErrors(['payroll' => 'There are no active employees to include in payroll.']);
        }

        DB::transaction(function () use ($request, $calculator, $validated, $employees, $start, $end) {
            $run = PayrollRun::create([
                'period_year' => $validated['period_year'],
                'period_month' => $validated['period_month'],
                'status' => 'draft',
                'prepared_by' => $request->user()->id,
            ]);

            foreach ($employees as $employee) {
                $this->assertAttendanceClosed($employee, $start, $end);
                $attendanceDays = AttendanceDay::with(['schedule.days'])
                    ->where('employee_id', $employee->id)
                    ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
                    ->orderBy('work_date')
                    ->get();

                $amounts = $calculator->calculate($employee, $validated['period_year'], $validated['period_month'], $attendanceDays);
                $run->lines()->create(array_merge($amounts, ['employee_id' => $employee->id]));
            }

            DB::table('payroll_events')->insert([
                'payroll_run_id' => $run->id,
                'actor_id' => $request->user()->id,
                'event_type' => 'prepared',
                'details' => json_encode(['employee_count' => $employees->count()], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('payrolls.index')->with('success', 'Payroll draft prepared from verified attendance.');
    }

    public function show(PayrollRun $payroll): View
    {
        $payroll->load(['lines.employee', 'lines.payments', 'events.actor']);

        return view('hr.payroll.show', compact('payroll'));
    }

    public function updateDeduction(Request $request, PayrollLine $payrollLine): RedirectResponse
    {
        abort_unless($payrollLine->payrollRun->status === 'draft', 422, 'Submitted or approved payroll is locked.');
        $validated = $request->validate([
            'deductions' => ['required', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);
        $netAmount = (float) $payrollLine->base_salary + (float) $payrollLine->overtime_amount - (float) $validated['deductions'];
        if ($netAmount < 0) {
            return back()->withErrors(['deductions' => 'Deductions cannot exceed the employee’s gross payroll amount.']);
        }

        DB::transaction(function () use ($payrollLine, $validated, $netAmount, $request) {
            $payrollLine->update(['deductions' => $validated['deductions'], 'net_amount' => $netAmount]);
            DB::table('payroll_events')->insert([
                'payroll_run_id' => $payrollLine->payroll_run_id,
                'actor_id' => $request->user()->id,
                'event_type' => 'deduction_updated',
                'details' => json_encode([
                    'employee_id' => $payrollLine->employee_id,
                    'deductions' => (float) $validated['deductions'],
                    'remarks' => $validated['remarks'] ?? null,
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Payroll deduction updated.');
    }

    public function submit(PayrollRun $payroll): RedirectResponse
    {
        abort_unless($payroll->status === 'draft', 422, 'Only a payroll draft can be submitted.');
        if (!$payroll->lines()->exists()) {
            throw ValidationException::withMessages(['payroll' => 'A payroll run must contain employee lines before submission.']);
        }

        DB::transaction(function () use ($payroll) {
            $payroll->update(['status' => 'pending_approval']);
            $this->recordEvent($payroll, request()->user()->id, 'submitted', []);
        });

        return back()->with('success', 'Payroll submitted to Company Admin for approval.');
    }

    public function approve(Request $request, PayrollRun $payroll): RedirectResponse
    {
        abort_unless($payroll->status === 'pending_approval', 422, 'Only a submitted payroll can be approved.');

        DB::transaction(function () use ($request, $payroll) {
            $payroll->update([
                'status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);
            DB::table('payroll_events')->insert([
                'payroll_run_id' => $payroll->id,
                'actor_id' => $request->user()->id,
                'event_type' => 'approved',
                'details' => json_encode([], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Payroll approved and locked.');
    }

    public function authorizePayment(Request $request, PayrollLine $payrollLine): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'paid_on' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $payrollLine, $validated) {
            $run = PayrollRun::whereKey($payrollLine->payroll_run_id)->lockForUpdate()->firstOrFail();
            if ($run->status !== 'approved') {
                throw ValidationException::withMessages(['payment' => 'Payments can only be authorized for approved payroll.']);
            }

            $paid = (float) $payrollLine->payments()->sum('amount');
            $remaining = (float) $payrollLine->net_amount - $paid;
            if ((float) $validated['amount'] > $remaining) {
                throw ValidationException::withMessages(['amount' => 'The payment cannot exceed the employee’s remaining payroll balance.']);
            }

            $payrollLine->payments()->create(array_merge($validated, ['authorized_by' => $request->user()->id]));
            DB::table('payroll_events')->insert([
                'payroll_run_id' => $run->id,
                'actor_id' => $request->user()->id,
                'event_type' => 'payment_authorized',
                'details' => json_encode([
                    'employee_id' => $payrollLine->employee_id,
                    'amount' => (float) $validated['amount'],
                    'reference' => $validated['reference'] ?? null,
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Payroll payment authorized.');
    }

    private function recordEvent(PayrollRun $run, int $actorId, string $event, array $details): void
    {
        DB::table('payroll_events')->insert([
            'payroll_run_id' => $run->id,
            'actor_id' => $actorId,
            'event_type' => $event,
            'details' => json_encode($details, JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function assertAttendanceClosed(Employee $employee, CarbonImmutable $periodStart, CarbonImmutable $periodEnd): void
    {
        $assignments = $employee->scheduleAssignments()
            ->with(['schedule.days'])
            ->whereDate('starts_on', '<=', $periodEnd->toDateString())
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $periodStart->toDateString()))
            ->get();
        if ($assignments->isEmpty()) {
            throw ValidationException::withMessages([
                'attendance' => 'Assign a work schedule to '.$employee->first_name.' '.$employee->last_name.' before preparing payroll.',
            ]);
        }

        for ($date = $periodStart; $date->lte($periodEnd); $date = $date->addDay()) {
            if ($date->lt($employee->joining_date)) {
                continue;
            }

            foreach ($assignments as $assignment) {
                $schedule = $assignment->schedule;
                if (
                    !$schedule
                    || $date->lt($assignment->starts_on)
                    || ($assignment->ends_on && $date->gt($assignment->ends_on))
                    || $date->lt($schedule->effective_from)
                    || ($schedule->effective_until && $date->gt($schedule->effective_until))
                    || !$schedule->is_active
                ) {
                    continue;
                }

                $scheduledDay = (bool) $schedule->days->firstWhere('weekday', $date->dayOfWeek)?->is_working;
                $publicHoliday = DB::table('company_holidays')->whereDate('holiday_date', $date->toDateString())->exists();
                if (!$scheduledDay || $publicHoliday) {
                    continue;
                }

                $day = AttendanceDay::where('employee_id', $employee->id)
                    ->whereDate('work_date', $date->toDateString())
                    ->first();
                if (!$day || $day->verification_status !== 'verified') {
                    throw ValidationException::withMessages([
                        'attendance' => 'Attendance must be closed and verified for '.$employee->first_name.' '.$employee->last_name.' on '.$date->toDateString().'.',
                    ]);
                }
            }
        }
    }
}
