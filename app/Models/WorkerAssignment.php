<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkerAssignment extends Model
{
    protected $fillable = ['site_worker_id', 'project_id', 'site_id', 'assignment_role', 'starts_on', 'ends_on', 'assigned_by'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(SiteWorker::class, 'site_worker_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Projects::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Sites::class);
    }
}
