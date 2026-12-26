<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Projects extends Model
{
    use SoftDeletes;

    public function progressHistory()
    {
        return $this->hasMany(ProjectProgress::class, 'project_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function projectManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'project_manager_id');
    }

    public function milestones()
    {
        return $this->hasMany(ProjectMilestone::class, 'project_id');
    }

    public function employeeAssignments(): HasMany
    {
        return $this->hasMany(EmployeeAssignment::class, 'project_id');
    }

    public function workerAssignments(): HasMany
    {
        return $this->hasMany(WorkerAssignment::class, 'project_id');
    }

    public function purchaseRequests()
    {
        return $this->hasMany(PurchaseRequest::class, 'project_id');
    }

    public function equipmentAssignments()
    {
        return $this->hasMany(EquipmentAssignment::class, 'project_id');
    }

    public function equipmentFuelRecords()
    {
        return $this->hasMany(EquipmentFuelRecord::class, 'project_id');
    }

    public function equipmentUsageRecords()
    {
        return $this->hasMany(EquipmentUsageRecord::class, 'project_id');
    }

    protected $fillable = [
        'project_code',
        'client_id',
        'project_name',
        'description',
        'project_manager_id',
        'start_date',
        'expected_end_date',
        'actual_end_date',
        'estimated_budget',
        'progress',
        'status',
        'site_address',
        'city',
    ];
}
