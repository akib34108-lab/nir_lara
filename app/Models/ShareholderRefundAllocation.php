<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShareholderRefundAllocation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'shareholder_refund_id',
        'shareholder_payment_allocation_id',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function refund(): BelongsTo
    {
        return $this->belongsTo(ShareholderRefund::class, 'shareholder_refund_id');
    }

    public function paymentAllocation(): BelongsTo
    {
        return $this->belongsTo(ShareholderPaymentAllocation::class, 'shareholder_payment_allocation_id')->withTrashed();
    }
}
