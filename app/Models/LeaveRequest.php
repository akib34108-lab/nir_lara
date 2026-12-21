<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveRequest extends Model
{
    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'starts_on',
        'ends_on',
        'requested_days',
        'reason',
        'status',
        'requires_project_review',
        'submitted_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'requested_days' => 'decimal:2',
            'requires_project_review' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function requiredApprovers(): HasMany
    {
        return $this->hasMany(LeaveRequiredApprover::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(LeaveApprovalEvent::class);
    }
}
