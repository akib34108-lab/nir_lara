<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InvestmentAgreement extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'investment_agreements';

    protected $fillable = [
        'shareholder_id',
        'flat_id',
        'site_id_snapshot',
        'agreement_no',
        'agreement_date',
        'total_amount',
        'share_percentage',
        'project_budget_snapshot',
        'allocation_flat_count',
        'down_payment',
        'payment_duration',
        'status',
        'agreement_file',
        'description',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'agreement_date' => 'date',
        'total_amount' => 'decimal:2',
        'share_percentage' => 'decimal:8',
        'project_budget_snapshot' => 'decimal:2',
        'allocation_flat_count' => 'integer',
        'down_payment' => 'decimal:2',
        'payment_duration' => 'integer',
        'status' => 'integer',
    ];

    public function shareholder(): BelongsTo
    {
        return $this->belongsTo(ShareHolders::class, 'shareholder_id');
    }

    public function flat(): BelongsTo
    {
        return $this->belongsTo(FloorFlat::class, 'flat_id');
    }

    public function allocationSite(): BelongsTo
    {
        return $this->belongsTo(Sites::class, 'site_id_snapshot');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function installments(): HasMany
    {
        return $this->hasMany(InvestmentInstallment::class, 'investment_agreement_id')
            ->orderBy('installment_no');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ShareholderPayment::class, 'investment_agreement_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(ShareholderRefund::class, 'investment_agreement_id');
    }

    public function installmentSummary(): array
    {
        return InvestmentInstallment::summarize(
            $this->installments()->getQuery(),
            (string) $this->total_amount,
            (string) ($this->down_payment ?? '0.00')
        );
    }
}
