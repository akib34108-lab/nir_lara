<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShareholderRefund extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_COMPLETED = 'Completed';
    public const STATUS_CANCELLED = 'Cancelled';

    public const METHODS = [
        'cash' => 'Cash',
        'bank_transfer' => 'Bank Transfer',
        'cheque' => 'Cheque',
        'other' => 'Other',
    ];

    public const REASONS = [
        'agreement_cancellation' => 'Investment Agreement Cancellation',
        'excess_payment' => 'Excess Payment',
        'investment_withdrawal' => 'Investment Withdrawal',
        'other' => 'Other Valid Business Reason',
    ];

    protected $fillable = [
        'shareholder_id',
        'investment_agreement_id',
        'shareholder_payment_id',
        'refund_reference',
        'refund_date',
        'amount',
        'refund_method',
        'refund_reason',
        'transaction_reference',
        'notes',
        'document_path',
        'status',
        'created_by',
        'updated_by',
        'cancelled_by',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'refund_date' => 'date',
            'amount' => 'decimal:2',
            'cancelled_at' => 'datetime',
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

    public function payment(): BelongsTo
    {
        return $this->belongsTo(ShareholderPayment::class, 'shareholder_payment_id')->withTrashed();
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(ShareholderRefundAllocation::class, 'shareholder_refund_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getRefundReferenceAttribute(): string
    {
        return $this->attributes['refund_reference'] ?? 'REF-'.str_pad((string) $this->getKey(), 6, '0', STR_PAD_LEFT);
    }
}
