<?php

namespace App\Services;

use App\Models\InvestmentAgreement;
use App\Models\InvestmentInstallment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class InvestmentInstallmentScheduleService
{
    public function generateForAgreement(InvestmentAgreement $agreement): int
    {
        if ((int) $agreement->status !== 1) {
            return 0;
        }

        if (InvestmentInstallment::withTrashed()
            ->where('investment_agreement_id', $agreement->getKey())
            ->exists()) {
            return 0;
        }

        $duration = (int) $agreement->payment_duration;
        if ($duration < 1) {
            throw new RuntimeException("Agreement {$agreement->getKey()} has no valid payment duration.");
        }

        $remainingCents = InvestmentInstallment::toCents((string) $agreement->total_amount)
            - InvestmentInstallment::toCents((string) ($agreement->down_payment ?? '0.00'));

        if ($remainingCents <= 0) {
            return 0;
        }

        if ($remainingCents < $duration) {
            throw ValidationException::withMessages([
                'payment_duration' => 'The remaining balance is too small to create a positive installment for every month.',
            ]);
        }

        $baseInstallmentCents = intdiv($remainingCents, $duration);
        $extraCents = $remainingCents % $duration;
        $agreementDate = Carbon::parse($agreement->agreement_date);

        for ($month = 0; $month < $duration; $month++) {
            $amountCents = $baseInstallmentCents + ($month < $extraCents ? 1 : 0);

            $agreement->installments()->create([
                'installment_no' => $month + 1,
                'amount' => InvestmentInstallment::fromCents($amountCents),
                'due_date' => $agreementDate->copy()->addMonthsNoOverflow($month)->toDateString(),
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);
        }

        return $duration;
    }
}
