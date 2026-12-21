<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Equipment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'equipment_code',
        'name',
        'equipment_category_id',
        'brand',
        'model',
        'serial_number',
        'purchase_date',
        'purchase_price',
        'description',
        'image_path',
        'operational_status',
        'meter_type',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'purchase_price' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class, 'equipment_category_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(EquipmentAssignment::class);
    }

    public function activeAssignment(): HasOne
    {
        return $this->hasOne(EquipmentAssignment::class)->where('status', 'active');
    }

    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(EquipmentMaintenanceRecord::class);
    }

    public function currentMaintenance(): HasOne
    {
        return $this->hasOne(EquipmentMaintenanceRecord::class)->where('status', 'in_progress');
    }

    public function fuelRecords(): HasMany
    {
        return $this->hasMany(EquipmentFuelRecord::class);
    }

    public function usageRecords(): HasMany
    {
        return $this->hasMany(EquipmentUsageRecord::class);
    }

    public function getAvailabilityAttribute(): string
    {
        if ($this->operational_status === 'retired') {
            return 'Retired';
        }

        $maintenance = $this->relationLoaded('currentMaintenance')
            ? $this->getRelation('currentMaintenance')
            : $this->currentMaintenance()->first();
        if ($maintenance) {
            return 'Under Maintenance';
        }

        if ($this->operational_status === 'out_of_service') {
            return 'Out of Service';
        }

        $assignment = $this->relationLoaded('activeAssignment')
            ? $this->getRelation('activeAssignment')
            : $this->activeAssignment()->first();

        return $assignment ? 'Assigned' : 'Available';
    }

    public function canBeAssigned(): bool
    {
        return $this->operational_status === 'available'
            && !$this->activeAssignment()->exists()
            && !$this->currentMaintenance()->exists();
    }
}
