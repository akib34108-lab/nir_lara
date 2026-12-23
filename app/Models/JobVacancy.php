<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobVacancy extends Model
{
    protected $fillable = [
        'job_title',
        'designation_id',
        'department_id',
        'number_of_vacancies',
        'employment_type',
        'job_location',
        'salary_minimum',
        'salary_maximum',
        'required_experience',
        'educational_requirements',
        'job_description',
        'required_skills',
        'application_deadline',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'application_deadline' => 'date',
            'salary_minimum' => 'decimal:2',
            'salary_maximum' => 'decimal:2',
        ];
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function scopeAcceptingApplications(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereDate('application_deadline', '>=', now()->toDateString());
    }

    public function isAcceptingApplications(): bool
    {
        return $this->status === 'published'
            && $this->application_deadline->toDateString() >= now()->toDateString();
    }
}
