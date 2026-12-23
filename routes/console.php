<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use App\Models\InvestmentAgreement;
use App\Services\InvestmentInstallmentScheduleService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('investment-installments:generate-missing {--agreement=}', function (
    InvestmentInstallmentScheduleService $scheduleService
) {
    $agreements = InvestmentAgreement::query()
        ->where('status', 1)
        ->when($this->option('agreement'), fn ($query, $id) => $query->whereKey($id))
        ->whereDoesntHave('installments')
        ->orderBy('id')
        ->get();

    foreach ($agreements as $agreement) {
        $createdCount = DB::transaction(function () use ($agreement, $scheduleService) {
            $lockedAgreement = InvestmentAgreement::query()
                ->lockForUpdate()
                ->findOrFail($agreement->getKey());

            return $scheduleService->generateForAgreement($lockedAgreement);
        });

        if ($createdCount > 0) {
            $this->info("Generated {$createdCount} installments for agreement {$agreement->agreement_no}.");
        } else {
            $this->line("Skipped agreement {$agreement->agreement_no}; it is inactive, already scheduled, or has no remaining balance.");
        }
    }

    if ($agreements->isEmpty()) {
        $this->info('No active agreements are missing installment schedules.');
    }
})->purpose('Generate schedules for active agreements that do not have installments');

Schedule::command('attendance:close-sessions')->everyMinute()->withoutOverlapping();
Schedule::command('attendance:close-day')
    ->dailyAt('23:59')
    ->timezone(config('attendance.timezone'))
    ->withoutOverlapping();
