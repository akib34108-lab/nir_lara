<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveType extends Model
{
    protected $fillable = ['name', 'code', 'annual_quota_days', 'carry_forward_enabled', 'max_carry_forward_days', 'allow_negative_balance', 'is_active'];

    protected function casts(): array
    {
        return [
            'annual_quota_days' => 'decimal:2',
            'max_carry_forward_days' => 'decimal:2',
            'carry_forward_enabled' => 'boolean',
            'allow_negative_balance' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function requests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }
}
