<?php

namespace App\Console\Commands;

use App\Services\AttendanceSessionCloser;
use Illuminate\Console\Command;

class CloseAttendanceSessions extends Command
{
    protected $signature = 'attendance:close-sessions';

    protected $description = 'Automatically close attendance sessions at their scheduled shift end';

    public function handle(AttendanceSessionCloser $closer): int
    {
        $closed = $closer->closeDueSessions();
        $this->info("Closed {$closed} attendance session(s) at scheduled shift end.");

        return self::SUCCESS;
    }
}
