<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobInterview extends Model
{
    protected $fillable = [
        'job_application_id',
        'interview_date',
        'interview_time',
        'interview_type',
        'meeting_link',
        'interview_location',
        'notes',
        'result',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['interview_date' => 'date'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class, 'job_application_id');
    }
}
