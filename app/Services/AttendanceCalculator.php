<?php

namespace App\Services;

use App\Models\AttendanceSession;
use App\Models\WorkSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceCalculator
{
    /**
     * @param Collection<int, AttendanceSession> $sessions
     * @return array{status: string, is_late: bool, is_early_leave: bool, worked_minutes: int, overtime_minutes: int}
     */
    public function summarize(WorkSchedule $schedule, CarbonImmutable $workDate, Collection $sessions): array
    {
        $ordered = $sessions->sortBy('started_at')->values();
        $workedMinutes = (int) $ordered->sum('worked_minutes');
        $hasOpenSession = $ordered->contains(fn (AttendanceSession $session) => $session->ended_at === null);

        $status = $hasOpenSession
            ? 'in_progress'
            : ($workedMinutes >= 360 ? 'present' : ($workedMinutes >= 240 ? 'half_day' : 'absent'));

        $isScheduledDay = (bool) $schedule->days()
            ->where('weekday', $workDate->dayOfWeek)
            ->value('is_working');
        $isPublicHoliday = DB::table('company_holidays')
            ->whereDate('holiday_date', $workDate->toDateString())
            ->exists();
        $isWorkingDay = $isScheduledDay && !$isPublicHoliday;
        $standardMinutes = (int) round((float) $schedule->standard_daily_hours * 60);
        $rawOvertime = (!$isWorkingDay || $isPublicHoliday)
            ? $workedMinutes
            : max(0, $workedMinutes - $standardMinutes);

        $threshold = (int) $schedule->overtime_threshold_minutes;
        $overtimeMinutes = $rawOvertime > $threshold ? $rawOvertime - $threshold : 0;
        $rounding = (int) $schedule->overtime_rounding_minutes;
        if ($rounding > 0) {
            $overtimeMinutes = intdiv($overtimeMinutes, $rounding) * $rounding;
        }

        $isLate = false;
        $isEarlyLeave = false;
        if ($ordered->isNotEmpty() && $isWorkingDay) {
            $timezone = config('attendance.timezone');
            $shiftStart = CarbonImmutable::parse($workDate->toDateString().' '.$schedule->shift_starts_at, $timezone);
            $shiftEnd = CarbonImmutable::parse($workDate->toDateString().' '.$schedule->shift_ends_at, $timezone);
            $startedAt = CarbonImmutable::parse($ordered->first()->getRawOriginal('started_at'), $timezone);
            $isLate = $startedAt->gt($shiftStart->addMinutes((int) $schedule->late_grace_minutes));

            if (!$hasOpenSession) {
                $endedAt = CarbonImmutable::parse($ordered->last()->getRawOriginal('ended_at'), $timezone);
                $isEarlyLeave = $endedAt->lt($shiftEnd->subMinutes((int) $schedule->early_grace_minutes));
            }
        }

        return [
            'status' => $status,
            'is_late' => $isLate,
            'is_early_leave' => $isEarlyLeave,
            'worked_minutes' => $workedMinutes,
            'overtime_minutes' => $overtimeMinutes,
        ];
    }
}
