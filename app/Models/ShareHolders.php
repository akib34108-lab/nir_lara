<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShareHolders extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'share_holders';

    protected $fillable = [
        'shareholder_code',
        'user_id',
        'name',
        'phone',
        'email',
        'nid_number',
        'date_of_birth',
        'occupation',
        'present_address',
        'permanent_address',
        'photo',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'status' => 'integer',
    ];

    // Shareholder created by user
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Shareholder updated by user
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Shareholder owns multiple flats
    public function flats(): HasMany
    {
        return $this->hasMany(FloorFlat::class, 'shareholder_id');
    }

    // Shareholder has multiple investment agreements
    public function investmentAgreements(): HasMany
    {
        return $this->hasMany(InvestmentAgreement::class, 'shareholder_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ShareholderPayment::class, 'shareholder_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(ShareholderRefund::class, 'shareholder_id');
    }

    // // Shareholder has multiple ledger entries
    // public function ledger(): HasMany
    // {
    //     return $this->hasMany(ShareholderLedger::class, 'shareholder_id');
    // }

    // Shareholder has multiple documents
    public function documents(): HasMany
    {
        return $this->hasMany(ShareholderDocument::class, 'shareholder_id');
    }
}
