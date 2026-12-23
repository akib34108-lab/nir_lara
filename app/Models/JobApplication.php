<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobApplication extends Model
{
    protected $fillable = [
        'job_vacancy_id',
        'applicant_name',
        'position_applied_for',
        'email',
        'phone',
        'address',
        'educational_qualification',
        'years_of_experience',
        'cv_storage_path',
        'cover_letter',
        'applied_at',
        'status',
        'notes',
        'employee_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'applied_at' => 'datetime',
            'years_of_experience' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(JobVacancy::class, 'job_vacancy_id');
    }

    public function interviews(): HasMany
    {
        return $this->hasMany(JobInterview::class);
    }
}
