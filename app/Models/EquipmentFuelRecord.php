<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class EquipmentFuelRecord extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'equipment_id',
        'project_id',
        'site_id',
        'fuel_type',
        'quantity',
        'unit',
        'unit_price',
        'total_cost',
        'fuel_date',
        'meter_reading',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'fuel_date' => 'date',
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'meter_reading' => 'decimal:2',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Projects::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Sites::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
