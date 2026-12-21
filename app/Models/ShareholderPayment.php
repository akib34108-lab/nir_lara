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

class ShareholderPayment extends Model
{
    use HasFactory, SoftDeletes;

    public const METHODS = [
        'cash' => 'Cash',
        'bank_transfer' => 'Bank Transfer',
        'cheque' => 'Cheque',
        'other' => 'Other',
    ];

    public const ALLOCATION_UNALLOCATED = 'Unallocated';

    public const ALLOCATION_PARTIAL = 'Partially Allocated';

    public const ALLOCATION_FULL = 'Fully Allocated';

    public const ALLOCATION_STATUSES = [
        self::ALLOCATION_UNALLOCATED,
        self::ALLOCATION_PARTIAL,
        self::ALLOCATION_FULL,
    ];

    protected $fillable = [
        'shareholder_id',
        'investment_agreement_id',
        'payment_date',
        'amount',
        'payment_method',
        'transaction_reference',
        'notes',
        'receipt_path',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function shareholder(): BelongsTo
    {
        return $this->belongsTo(ShareHolders::class, 'shareholder_id')->withTrashed();
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(InvestmentAgreement::class, 'investment_agreement_id')->withTrashed();
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(ShareholderPaymentAllocation::class, 'shareholder_payment_id');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(ShareholderPaymentReceipt::class, 'shareholder_payment_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(ShareholderRefund::class, 'shareholder_payment_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getAllocatedAmountAttribute(): string
    {
        return $this->allocatedAmount();
    }

    public function allocatedAmount(): string
    {
        if (array_key_exists('allocated_amount', $this->attributes)) {
            return InvestmentInstallment::fromCents(
                InvestmentInstallment::toCents((string) $this->attributes['allocated_amount'])
            );
        }

        $amount = $this->allocations()->sum('amount');

        return InvestmentInstallment::fromCents(
            InvestmentInstallment::toCents((string) ($amount ?? '0'))
        );
    }

    public function getUnallocatedAmountAttribute(): string
    {
        return InvestmentInstallment::fromCents(
            InvestmentInstallment::toCents((string) $this->amount)
            - InvestmentInstallment::toCents($this->allocatedAmount())
        );
    }

    public function getAllocationStatusAttribute(): string
    {
        $allocatedCents = InvestmentInstallment::toCents($this->allocatedAmount());
        $amountCents = InvestmentInstallment::toCents((string) $this->amount);

        if ($allocatedCents <= 0) {
            return self::ALLOCATION_UNALLOCATED;
        }

        return $allocatedCents >= $amountCents
            ? self::ALLOCATION_FULL
            : self::ALLOCATION_PARTIAL;
    }

    public function getPaymentReferenceAttribute(): string
    {
        return 'PAY-'.str_pad((string) $this->getKey(), 6, '0', STR_PAD_LEFT);
    }

    public function scopeWithAllocatedAmount(Builder $query): Builder
    {
        if ($query->getQuery()->columns === null) {
            $query->select('shareholder_payments.*');
        }

        return $query->addSelect([
            'allocated_amount' => DB::raw(self::allocatedAmountSqlExpression()),
        ]);
    }

    public function scopeWithAllocationStatus(Builder $query, string $status): Builder
    {
        $allocatedAmount = self::allocatedAmountSqlExpression();

        return match ($status) {
            self::ALLOCATION_UNALLOCATED => $query->whereRaw("{$allocatedAmount} = 0"),
            self::ALLOCATION_PARTIAL => $query
                ->whereRaw("{$allocatedAmount} > 0")
                ->whereRaw("{$allocatedAmount} < shareholder_payments.amount"),
            self::ALLOCATION_FULL => $query->whereRaw("{$allocatedAmount} >= shareholder_payments.amount"),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public static function allocatedAmountSqlExpression(): string
    {
        if (! Schema::hasTable('shareholder_payment_allocations')) {
            return '0';
        }

        if (
            ! Schema::hasColumn('shareholder_payment_allocations', 'shareholder_payment_id')
            || ! Schema::hasColumn('shareholder_payment_allocations', 'amount')
        ) {
            throw new \LogicException(
                'The shareholder_payment_allocations table must have shareholder_payment_id and amount columns.'
            );
        }

        $deletedAtFilter = Schema::hasColumn('shareholder_payment_allocations', 'deleted_at')
            ? ' AND spa.deleted_at IS NULL'
            : '';

        return '(SELECT COALESCE(SUM(spa.amount), 0) FROM shareholder_payment_allocations AS spa'
            .' WHERE spa.shareholder_payment_id = shareholder_payments.id'.$deletedAtFilter.')';
    }
}
