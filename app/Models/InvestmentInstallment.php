<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InvestmentInstallment extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_PENDING = 'Pending';

    public const STATUS_PARTIAL_PAID = 'Partial Paid';

    public const STATUS_PAID = 'Paid';

    public const STATUS_OVERDUE = 'Overdue';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PARTIAL_PAID,
        self::STATUS_PAID,
        self::STATUS_OVERDUE,
    ];

    protected $fillable = [
        'investment_agreement_id',
        'installment_no',
        'amount',
        'due_date',
        'note',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'installment_no' => 'integer',
            'amount' => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(InvestmentAgreement::class, 'investment_agreement_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(ShareholderPaymentAllocation::class, 'investment_installment_id');
    }

    public function getPaidAmountAttribute(): string
    {
        return $this->paidAmount();
    }

    public function paidAmount(): string
    {
        if (array_key_exists('paid_amount', $this->attributes)) {
            return self::fromCents(self::toCents((string) $this->attributes['paid_amount']));
        }

        if (! self::allocationTableIsAvailable()) {
            return '0.00';
        }

        $paidCents = self::toCents((string) (DB::table('shareholder_payment_allocations')
            ->where('investment_installment_id', $this->getKey())
            ->when(
                Schema::hasColumn('shareholder_payment_allocations', 'deleted_at'),
                fn ($query) => $query->whereNull('deleted_at')
            )
            ->sum('amount') ?? '0'));

        $refundedCents = 0;
        if (self::refundTableIsAvailable()) {
            $refundedCents = self::toCents((string) (DB::table('shareholder_refund_allocations as sra')
                ->join('shareholder_payment_allocations as spa', 'spa.id', '=', 'sra.shareholder_payment_allocation_id')
                ->join('shareholder_refunds as sr', 'sr.id', '=', 'sra.shareholder_refund_id')
                ->where('spa.investment_installment_id', $this->getKey())
                ->where('sr.status', ShareholderRefund::STATUS_COMPLETED)
                ->whereNull('sra.deleted_at')
                ->whereNull('spa.deleted_at')
                ->whereNull('sr.deleted_at')
                ->sum('sra.amount') ?? '0'));
        }

        return self::fromCents(max(0, $paidCents - $refundedCents));
    }

    public function hasPaymentAllocations(): bool
    {
        return self::allocationTableIsAvailable()
            && DB::table('shareholder_payment_allocations')
                ->where('investment_installment_id', $this->getKey())
                ->when(
                    Schema::hasColumn('shareholder_payment_allocations', 'deleted_at'),
                    fn ($query) => $query->whereNull('deleted_at')
                )
                ->exists();
    }

    public function getStatusAttribute(): string
    {
        $paidCents = self::toCents($this->paidAmount());
        $amountCents = self::toCents((string) $this->amount);

        if ($paidCents >= $amountCents) {
            return self::STATUS_PAID;
        }

        if ($paidCents > 0) {
            return self::STATUS_PARTIAL_PAID;
        }

        return $this->due_date->lt(today())
            ? self::STATUS_OVERDUE
            : self::STATUS_PENDING;
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        $paidAmount = self::paidAmountSqlExpression();

        return match ($status) {
            self::STATUS_PAID => $query->whereRaw("{$paidAmount} >= investment_installments.amount"),
            self::STATUS_PARTIAL_PAID => $query
                ->whereRaw("{$paidAmount} > 0")
                ->whereRaw("{$paidAmount} < investment_installments.amount"),
            self::STATUS_PENDING => $query
                ->whereRaw("{$paidAmount} = 0")
                ->whereDate('investment_installments.due_date', '>=', today()),
            self::STATUS_OVERDUE => $query
                ->whereRaw("{$paidAmount} < investment_installments.amount")
                ->whereDate('investment_installments.due_date', '<', today()),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function scopeWithPaidAmount(Builder $query): Builder
    {
        if ($query->getQuery()->columns === null) {
            $query->select('investment_installments.*');
        }

        return $query->addSelect([
            'paid_amount' => DB::raw(self::paidAmountSqlExpression()),
        ]);
    }

    public static function summarize(
        Builder $query,
        string $totalInvestment,
        string $downPayment = '0.00'
    ): array {
        $query = (clone $query)->reorder();
        $paymentSql = self::paidAmountSqlExpression();
        $totals = (clone $query)
            ->selectRaw(
                'COUNT(*) as installment_count, '
                .'COALESCE(SUM(investment_installments.amount), 0) as total_scheduled, '
                .'COALESCE(SUM('.$paymentSql.'), 0) as total_paid'
            )
            ->first();

        $statusCounts = [];
        foreach (self::STATUSES as $status) {
            $statusCounts[$status] = (clone $query)->withStatus($status)->count();
        }

        $scheduledCents = self::toCents((string) $totals->total_scheduled);
        $paidCents = self::toCents((string) $totals->total_paid);

        return [
            'total_investment' => $totalInvestment,
            'down_payment' => self::fromCents(self::toCents($downPayment)),
            'total_scheduled' => self::fromCents($scheduledCents),
            'total_paid' => self::fromCents($paidCents),
            'total_outstanding' => self::fromCents(
                self::toCents($totalInvestment)
                    - self::toCents($downPayment)
                    - $paidCents
            ),
            'installment_count' => (int) $totals->installment_count,
            'status_counts' => $statusCounts,
        ];
    }

    public static function toCents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    public static function fromCents(int $cents): string
    {
        $absoluteCents = abs($cents);
        $sign = $cents < 0 ? '-' : '';

        return $sign.intdiv($absoluteCents, 100).'.'.str_pad((string) ($absoluteCents % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function paidAmountSqlExpression(): string
    {
        if (! self::allocationTableIsAvailable()) {
            return '0';
        }

        $deletedAtFilter = Schema::hasColumn('shareholder_payment_allocations', 'deleted_at')
            ? ' AND spa.deleted_at IS NULL'
            : '';

        $paidExpression = '(SELECT COALESCE(SUM(spa.amount), 0) FROM shareholder_payment_allocations AS spa'
            .' WHERE spa.investment_installment_id = investment_installments.id'.$deletedAtFilter.')';

        if (! self::refundTableIsAvailable()) {
            return $paidExpression;
        }

        $refundDeletedFilter = Schema::hasColumn('shareholder_refund_allocations', 'deleted_at')
            ? ' AND sra.deleted_at IS NULL'
            : '';
        $refundDeletedFilter .= Schema::hasColumn('shareholder_refunds', 'deleted_at')
            ? ' AND sr.deleted_at IS NULL'
            : '';

        $refundedExpression = '(SELECT COALESCE(SUM(sra.amount), 0)'
            .' FROM shareholder_refund_allocations AS sra'
            .' JOIN shareholder_payment_allocations AS spa'
            .' ON spa.id = sra.shareholder_payment_allocation_id'
            .' JOIN shareholder_refunds AS sr ON sr.id = sra.shareholder_refund_id'
            .' WHERE spa.investment_installment_id = investment_installments.id'
            ." AND sr.status = 'Completed'"
            .$refundDeletedFilter
            .$deletedAtFilter.')';

        return '(CASE WHEN (('.$paidExpression.') - ('.$refundedExpression.')) > 0'
            .' THEN (('.$paidExpression.') - ('.$refundedExpression.')) ELSE 0 END)';
    }

    private static function allocationTableIsAvailable(): bool
    {
        if (! Schema::hasTable('shareholder_payment_allocations')) {
            return false;
        }

        if (
            ! Schema::hasColumn('shareholder_payment_allocations', 'investment_installment_id')
            || ! Schema::hasColumn('shareholder_payment_allocations', 'amount')
        ) {
            throw new \LogicException(
                'The shareholder_payment_allocations table must have investment_installment_id and amount columns to calculate installment payments.'
            );
        }

        return true;
    }

    private static function refundTableIsAvailable(): bool
    {
        return Schema::hasTable('shareholder_refund_allocations')
            && Schema::hasTable('shareholder_refunds')
            && Schema::hasColumn('shareholder_refund_allocations', 'shareholder_payment_allocation_id')
            && Schema::hasColumn('shareholder_refund_allocations', 'amount');
    }
}
