<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkSchedule extends Model
{
    protected $fillable = [
        'name',
        'location_type',
        'effective_from',
        'effective_until',
        'shift_starts_at',
        'shift_ends_at',
        'break_minutes',
        'standard_daily_hours',
        'late_grace_minutes',
        'early_grace_minutes',
        'overtime_threshold_minutes',
        'overtime_rounding_minutes',
        'regular_overtime_multiplier',
        'weekly_holiday_overtime_multiplier',
        'public_holiday_overtime_multiplier',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_until' => 'date',
            'standard_daily_hours' => 'decimal:2',
            'regular_overtime_multiplier' => 'decimal:2',
            'weekly_holiday_overtime_multiplier' => 'decimal:2',
            'public_holiday_overtime_multiplier' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function days(): HasMany
    {
        return $this->hasMany(WorkScheduleDay::class);
    }
}
