<?php

namespace App\Services;

use App\Models\AttendanceDay;
use App\Models\AttendanceSession;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class AttendanceSessionCloser
{
    public function __construct(private readonly AttendanceCalculator $calculator)
    {
    }

    public function closeDueSessions(?CarbonImmutable $now = null): int
    {
        $timezone = config('attendance.timezone');
        $now = ($now ?? CarbonImmutable::now($timezone))->setTimezone($timezone);
        $closed = 0;

        $sessions = AttendanceSession::query()
            ->whereNull('ended_at')
            ->with('attendanceDay.schedule')
            ->get();

        foreach ($sessions as $session) {
            $day = $session->attendanceDay;
            $schedule = $day?->schedule;
            if (!$day || !$schedule) {
                continue;
            }

            $shiftEnd = CarbonImmutable::parse(
                $day->work_date->toDateString().' '.$schedule->shift_ends_at,
                $timezone
            );
            if ($shiftEnd->gt($now)) {
                continue;
            }

            $wasClosed = DB::transaction(function () use ($session, $now, $timezone) {
                $lockedSession = AttendanceSession::query()
                    ->whereKey($session->id)
                    ->whereNull('ended_at')
                    ->lockForUpdate()
                    ->first();
                if (!$lockedSession) {
                    return false;
                }

                $day = AttendanceDay::query()
                    ->whereKey($lockedSession->attendance_day_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $day->load('schedule.days');
                $shiftEnd = CarbonImmutable::parse(
                    $day->work_date->toDateString().' '.$day->schedule->shift_ends_at,
                    $timezone
                );
                if ($shiftEnd->gt($now)) {
                    return false;
                }

                $startedAt = CarbonImmutable::parse(
                    $lockedSession->getRawOriginal('started_at'),
                    $timezone
                );
                $durationMinutes = max(0, (int) $startedAt->diffInMinutes($shiftEnd));
                $breakMinutes = min((int) $day->schedule->break_minutes, $durationMinutes);

                $lockedSession->update([
                    'ended_at' => $shiftEnd->toDateTimeString(),
                    'break_minutes' => $breakMinutes,
                    'worked_minutes' => max(0, $durationMinutes - $breakMinutes),
                ]);

                $day->load(['schedule.days', 'sessions']);
                $day->update($this->calculator->summarize(
                    $day->schedule,
                    CarbonImmutable::parse($day->work_date->toDateString(), $timezone),
                    $day->sessions
                ));

                return true;
            });

            $closed += (int) $wasClosed;
        }

        return $closed;
    }
}
