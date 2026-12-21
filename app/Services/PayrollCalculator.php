<?php

namespace App\Services;

use App\Models\AttendanceDay;
use App\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class PayrollCalculator
{
    /**
     * @param Collection<int, AttendanceDay> $attendanceDays
     * @return array{base_salary: float, worked_days: int, overtime_minutes: int, overtime_amount: float, deductions: float, net_amount: float}
     */
    public function calculate(Employee $employee, int $year, int $month, Collection $attendanceDays, float $deductions = 0): array
    {
        if ($attendanceDays->contains(fn (AttendanceDay $day) => $day->verification_status !== 'verified')) {
            throw ValidationException::withMessages([
                'attendance' => 'All attendance days must be verified before payroll can be prepared.',
            ]);
        }

        $periodStart = CarbonImmutable::create($year, $month, 1)->startOfMonth();
        $periodEnd = $periodStart->endOfMonth();
        $scheduleAssignments = $employee->scheduleAssignments()
            ->with(['schedule.days'])
            ->whereDate('starts_on', '<=', $periodEnd->toDateString())
            ->where(function ($query) use ($periodStart) {
                $query->whereNull('ends_on')
                    ->orWhereDate('ends_on', '>=', $periodStart->toDateString());
            })
            ->get();

        $monthlyStandardHours = 0.0;
        for ($date = $periodStart; $date->lte($periodEnd); $date = $date->addDay()) {
            foreach ($scheduleAssignments as $assignment) {
                if ($date->lt($assignment->starts_on) || ($assignment->ends_on && $date->gt($assignment->ends_on))) {
                    continue;
                }

                $schedule = $assignment->schedule;
                if (!$schedule || $date->lt($schedule->effective_from) || ($schedule->effective_until && $date->gt($schedule->effective_until))) {
                    continue;
                }

                $isWorkingDay = (bool) $schedule->days->firstWhere('weekday', $date->dayOfWeek)?->is_working;
                if ($isWorkingDay) {
                    $monthlyStandardHours += (float) $schedule->standard_daily_hours;
                }
            }
        }

        if ($monthlyStandardHours <= 0) {
            throw ValidationException::withMessages([
                'attendance' => 'Assign an effective work schedule before preparing payroll.',
            ]);
        }

        $hourlyRate = $employee->overtime_hourly_rate !== null
            ? (float) $employee->overtime_hourly_rate
            : (float) $employee->monthly_salary / $monthlyStandardHours;
        $overtimeAmount = 0.0;
        $overtimeMinutes = 0;
        $workedDays = 0;

        foreach ($attendanceDays as $day) {
            $workedDays += in_array($day->status, ['present', 'half_day'], true) ? 1 : 0;
            $minutes = (int) $day->overtime_minutes;
            $overtimeMinutes += $minutes;
            if ($minutes === 0) {
                continue;
            }

            $schedule = $day->schedule;
            $isWorkingDay = (bool) $schedule->days->firstWhere('weekday', $day->work_date->dayOfWeek)?->is_working;
            $isPublicHoliday = DB::table('company_holidays')
                ->whereDate('holiday_date', $day->work_date->toDateString())
                ->exists();
            $multiplier = $isPublicHoliday
                ? (float) $schedule->public_holiday_overtime_multiplier
                : (!$isWorkingDay
                    ? (float) $schedule->weekly_holiday_overtime_multiplier
                    : (float) $schedule->regular_overtime_multiplier);

            $overtimeAmount += ($minutes / 60) * $hourlyRate * $multiplier;
        }

        $baseSalary = (float) $employee->monthly_salary;
        $deductions = max(0, $deductions);

        return [
            'base_salary' => $baseSalary,
            'worked_days' => $workedDays,
            'overtime_minutes' => $overtimeMinutes,
            'overtime_amount' => round($overtimeAmount, 2),
            'deductions' => round($deductions, 2),
            'net_amount' => round($baseSalary + $overtimeAmount - $deductions, 2),
        ];
    }
}
