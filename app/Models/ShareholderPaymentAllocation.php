<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShareholderPaymentAllocation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'shareholder_payment_id',
        'investment_installment_id',
        'amount',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(ShareholderPayment::class, 'shareholder_payment_id')->withTrashed();
    }

    public function installment(): BelongsTo
    {
        return $this->belongsTo(InvestmentInstallment::class, 'investment_installment_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
