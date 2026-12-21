<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShareholderPaymentReceipt extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_ISSUED = 'Issued';
    public const STATUS_VOID = 'Void';

    protected $fillable = [
        'shareholder_payment_id',
        'receipt_no',
        'status',
        'issued_at',
        'last_reprinted_at',
        'reprint_count',
        'payment_snapshot',
        'issued_by',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'last_reprinted_at' => 'datetime',
            'reprint_count' => 'integer',
            'payment_snapshot' => 'array',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(ShareholderPayment::class, 'shareholder_payment_id')->withTrashed();
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
