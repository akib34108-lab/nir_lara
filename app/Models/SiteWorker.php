<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SiteWorker extends Model
{
    protected $fillable = ['worker_code', 'user_id', 'name', 'contractor_name', 'phone', 'nid_number', 'joining_date', 'status'];

    protected function casts(): array
    {
        return ['joining_date' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(WorkerAssignment::class);
    }

    public function attendanceDays(): HasMany
    {
        return $this->hasMany(AttendanceDay::class);
    }
}
