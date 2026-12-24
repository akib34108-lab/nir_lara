<?php

namespace App\Http\Controllers;

use App\Models\FloorFlat;
use App\Models\InvestmentAgreement;
use App\Models\InvestmentInstallment;
use App\Models\ShareHolders;
use App\Models\ShareholderPayment;
use App\Models\ShareholderRefund;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ShareholderDashboardController extends Controller
{
    private const PORTFOLIO_AGREEMENT_STATUSES = [1, 2];

    public function index(): View
    {
        session(['dashboard_context' => 'shareholder']);

        $agreements = InvestmentAgreement::query()
            ->whereIn('status', self::PORTFOLIO_AGREEMENT_STATUSES);
        $totalCommitment = (string) (clone $agreements)->sum('total_amount');

        $payments = ShareholderPayment::query()
            ->whereHas('agreement', fn (Builder $query) => $this->constrainPortfolioAgreement($query));
        $totalPayments = (string) (clone $payments)->sum('amount');
        $totalRefunds = (string) ShareholderRefund::query()
            ->where('status', ShareholderRefund::STATUS_COMPLETED)
            ->whereHas('agreement', fn (Builder $query) => $this->constrainPortfolioAgreement($query))
            ->sum('amount');

        $paidCents = max(
            0,
            InvestmentInstallment::toCents($totalPayments)
                - InvestmentInstallment::toCents($totalRefunds)
        );
        $commitmentCents = InvestmentInstallment::toCents($totalCommitment);
        $remainingCents = max(0, $commitmentCents - $paidCents);
        $paymentProgress = $commitmentCents > 0
            ? round(min(100, ($paidCents / $commitmentCents) * 100), 2)
            : 0;

        $ownedFlats = FloorFlat::query()
            ->whereNotNull('shareholder_id')
            ->whereHas('shareholder')
            ->whereHas('floor.building.site')
            ->with('floor.building.site')
            ->get();

        $projectStatuses = [
            1 => ['label' => 'Planning', 'class' => 'planning'],
            2 => ['label' => 'Active', 'class' => 'active'],
            3 => ['label' => 'On Hold', 'class' => 'on-hold'],
            4 => ['label' => 'Completed', 'class' => 'completed'],
            5 => ['label' => 'Cancelled', 'class' => 'cancelled'],
        ];

        $projects = $ownedFlats
            ->groupBy(fn (FloorFlat $flat) => $flat->floor->building->site->getKey())
            ->map(function (Collection $flats) use ($projectStatuses): array {
                $site = $flats->first()->floor->building->site;
                $status = $projectStatuses[(int) $site->project_status] ?? [
                    'label' => 'Unknown',
                    'class' => 'unknown',
                ];

                return [
                    'site' => $site,
                    'shares' => $flats->count(),
                    'status_label' => $status['label'],
                    'status_class' => $status['class'],
                ];
            })
            ->sortBy(fn (array $project) => $project['site']->project_name)
            ->values();

        $nextInstallment = InvestmentInstallment::query()
            ->whereDate('due_date', '>=', today())
            ->whereHas('agreement', fn (Builder $query) => $this->constrainPortfolioAgreement($query))
            ->whereRaw(InvestmentInstallment::paidAmountSqlExpression().' < investment_installments.amount')
            ->with('agreement.flat.floor.building.site')
            ->orderBy('due_date')
            ->orderBy('installment_no')
            ->first();

        $nextInstallmentRemaining = $nextInstallment
            ? InvestmentInstallment::fromCents(max(
                0,
                InvestmentInstallment::toCents((string) $nextInstallment->amount)
                    - InvestmentInstallment::toCents($nextInstallment->paidAmount())
            ))
            : '0.00';

        $recentPayments = (clone $payments)
            ->with(['shareholder', 'agreement.flat.floor.building.site'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $recentAgreements = (clone $agreements)
            ->with(['shareholder', 'flat.floor.building.site'])
            ->orderByDesc('agreement_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $activities = collect();
        foreach ($recentPayments as $payment) {
            $activities->push([
                'sort_date' => $payment->payment_date,
                'icon' => 'mdi-cash-check',
                'title' => 'Payment recorded',
                'description' => '৳ '.number_format((float) $payment->amount, 2)
                    .' received from '.($payment->shareholder?->name ?? 'a shareholder').'.',
                'date' => $payment->payment_date?->format('d F Y'),
            ]);
        }
        foreach ($recentAgreements as $agreement) {
            $activities->push([
                'sort_date' => $agreement->agreement_date,
                'icon' => 'mdi-file-document-outline',
                'title' => 'Investment agreement recorded',
                'description' => '৳ '.number_format((float) $agreement->total_amount, 2)
                    .' committed by '.($agreement->shareholder?->name ?? 'a shareholder').'.',
                'date' => $agreement->agreement_date?->format('d F Y'),
            ]);
        }

        $activities = $activities
            ->sortByDesc('sort_date')
            ->take(4)
            ->values();

        return view('dashboards.shareholder', [
            'activities' => $activities,
            'activeProjects' => $projects
                ->filter(fn (array $project) => (int) $project['site']->project_status === 2)
                ->count(),
            'nextInstallment' => $nextInstallment,
            'nextInstallmentRemaining' => $nextInstallmentRemaining,
            'paymentProgress' => $paymentProgress,
            'projects' => $projects,
            'recentPayments' => $recentPayments,
            'shareholderCount' => ShareHolders::count(),
            'totalCommitment' => InvestmentInstallment::fromCents($commitmentCents),
            'totalShares' => $ownedFlats->count(),
            'amountInvested' => InvestmentInstallment::fromCents($paidCents),
            'remainingAmount' => InvestmentInstallment::fromCents($remainingCents),
        ]);
    }

    private function constrainPortfolioAgreement(Builder $query): Builder
    {
        return $query
            ->whereIn('status', self::PORTFOLIO_AGREEMENT_STATUSES)
            ->whereNull('deleted_at');
    }
}
