<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingRecord extends Model
{
    protected $fillable = ['training_id', 'employee_id', 'site_worker_id', 'status', 'completed_on', 'certificate_expires_on', 'certificate_path', 'remarks'];

    protected function casts(): array
    {
        return ['completed_on' => 'date', 'certificate_expires_on' => 'date'];
    }

    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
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
