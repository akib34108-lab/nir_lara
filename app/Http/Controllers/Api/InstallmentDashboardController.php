<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InvestmentAgreement;
use App\Models\InvestmentInstallment;
use App\Models\ShareHolders;
use App\Models\ShareholderPayment;
use App\Models\ShareholderRefund;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InstallmentDashboardController extends Controller
{
    private const AGREEMENT_STATUSES = [1, 2];

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $shareholder = null;
        $accessType = 'staff';

        if ($user->hasRole('Shareholder')) {
            $shareholder = $user->shareholder;
            $accessType = 'shareholder';

            if (! $shareholder) {
                return response()->json([
                    'message' => 'No shareholder profile is linked to this account.',
                ], 403);
            }
        } elseif (! $user->can('investmentinstallment-view')) {
            return response()->json([
                'message' => "Sorry! You don't have permission to access this page.",
            ], 403);
        }

        $agreements = InvestmentAgreement::query()
            ->whereIn('status', self::AGREEMENT_STATUSES)
            ->when(
                $shareholder,
                fn ($query) => $query->where('shareholder_id', $shareholder->getKey())
            )
            ->with([
                'flat.floor.building.site',
                'allocationSite',
                'installments' => fn ($query) => $query
                    ->withPaidAmount()
                    ->orderBy('installment_no'),
            ])
            ->orderBy('agreement_date')
            ->orderBy('agreement_no')
            ->get();

        $agreementIds = $agreements->modelKeys();
        $paymentsQuery = ShareholderPayment::query()
            ->whereIn('investment_agreement_id', $agreementIds)
            ->when(
                $shareholder,
                fn ($query) => $query->where('shareholder_id', $shareholder->getKey())
            );
        $totalPaymentCents = InvestmentInstallment::toCents(
            (string) (clone $paymentsQuery)->sum('amount')
        );

        $refundsQuery = ShareholderRefund::query()
            ->whereIn('investment_agreement_id', $agreementIds)
            ->where('status', ShareholderRefund::STATUS_COMPLETED)
            ->when(
                $shareholder,
                fn ($query) => $query->where('shareholder_id', $shareholder->getKey())
            );
        $totalRefundCents = InvestmentInstallment::toCents(
            (string) (clone $refundsQuery)->sum('amount')
        );
        $totalPaidCents = max(0, $totalPaymentCents - $totalRefundCents);

        $agreementDetails = $agreements->mapWithKeys(function (InvestmentAgreement $agreement): array {
            $flat = $agreement->flat;
            $building = $flat?->floor?->building;
            $site = $building?->site ?? $agreement->allocationSite;

            return [
                $agreement->getKey() => [
                    'agreement_no' => $agreement->agreement_no,
                    'project_name' => $site?->project_name,
                    'building_name' => $building?->name,
                    'flat_number' => $flat?->flat_number,
                ],
            ];
        });

        $installments = $agreements->flatMap(function (InvestmentAgreement $agreement) use ($agreementDetails) {
            $details = $agreementDetails->get($agreement->getKey());

            return $agreement->installments->map(function (InvestmentInstallment $installment) use ($details): array {
                $amountCents = InvestmentInstallment::toCents((string) $installment->amount);
                $paidCents = InvestmentInstallment::toCents($installment->paidAmount());
                $remainingCents = max(0, $amountCents - $paidCents);
                $dueDate = $installment->due_date->toDateString();
                $status = match (true) {
                    $paidCents >= $amountCents => 'Paid',
                    $paidCents > 0 => 'Partial',
                    $dueDate < today()->toDateString() => 'Overdue',
                    $dueDate === today()->toDateString() => 'Due',
                    default => 'Pending',
                };

                return array_merge($details, [
                    'installment_no' => $installment->installment_no,
                    'due_date' => $dueDate,
                    'amount' => InvestmentInstallment::fromCents($amountCents),
                    'paid_amount' => InvestmentInstallment::fromCents($paidCents),
                    'remaining_amount' => InvestmentInstallment::fromCents($remainingCents),
                    'status' => $status,
                ]);
            });
        })->sort(function (array $left, array $right): int {
            return [$left['due_date'], $left['installment_no']]
                <=> [$right['due_date'], $right['installment_no']];
        })->values();

        $nextInstallment = $installments->first(
            fn (array $installment) => $installment['due_date'] >= today()->toDateString()
                && InvestmentInstallment::toCents($installment['remaining_amount']) > 0
        );

        $totalInvestmentCents = $agreements->sum(
            fn (InvestmentAgreement $agreement) => InvestmentInstallment::toCents((string) $agreement->total_amount)
        );

        $payments = (clone $paymentsQuery)
            ->withAllocatedAmount()
            ->with([
                'receipts' => fn ($query) => $query
                    ->where('status', 'Issued')
                    ->latest('issued_at'),
            ])
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(function (ShareholderPayment $payment) use ($agreementDetails): array {
                $receipt = $payment->receipts->first();

                return array_merge($agreementDetails->get($payment->investment_agreement_id, []), [
                    'payment_date' => $payment->payment_date->toDateString(),
                    'receipt_number' => $receipt?->receipt_no,
                    'receipt_status' => $receipt?->status,
                    'amount' => (string) $payment->amount,
                    'payment_method' => ShareholderPayment::METHODS[$payment->payment_method]
                        ?? $payment->payment_method,
                    'status' => match ($payment->allocation_status) {
                        ShareholderPayment::ALLOCATION_FULL => 'Paid',
                        ShareholderPayment::ALLOCATION_PARTIAL => 'Partial',
                        default => 'Unallocated',
                    },
                ]);
            });

        return response()->json([
            'data' => [
                'access_type' => $accessType,
                'summary' => [
                    'total_investment' => InvestmentInstallment::fromCents($totalInvestmentCents),
                    'total_paid' => InvestmentInstallment::fromCents($totalPaidCents),
                    'outstanding_due' => InvestmentInstallment::fromCents(
                        max(0, $totalInvestmentCents - $totalPaidCents)
                    ),
                    'next_installment_amount' => $nextInstallment['remaining_amount'] ?? null,
                    'next_installment_due_date' => $nextInstallment['due_date'] ?? null,
                ],
                'agreements' => $agreements->map(function (InvestmentAgreement $agreement) use ($agreementDetails): array {
                    return array_merge($agreementDetails->get($agreement->getKey()), [
                        'agreement_date' => $agreement->agreement_date?->toDateString(),
                        'total_amount' => (string) $agreement->total_amount,
                        'down_payment' => (string) $agreement->down_payment,
                        'payment_duration' => $agreement->payment_duration,
                    ]);
                })->values(),
                'installments' => $installments,
                'payments' => $payments,
            ],
        ]);
    }
}
