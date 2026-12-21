<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SafetyTrainingRecord extends Model
{
    protected $fillable = ['employee_id', 'site_worker_id', 'training_title', 'trained_on', 'expires_on', 'provider', 'result', 'remarks', 'recorded_by'];

    protected function casts(): array
    {
        return ['trained_on' => 'date', 'expires_on' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(SiteWorker::class, 'site_worker_id');
    }
}
