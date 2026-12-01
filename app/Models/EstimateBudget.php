<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EstimateBudget extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'site_id',
        'created_by',
        'updated_by',
    ];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Sites::class, 'site_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(EstimateBudgetItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function totalAllocatedAmount(): float
    {
        return round((float) $this->items->sum('estimated_amount'), 2);
    }

    public function totalAllocationPercentage(): float
    {
        $budget = (float) ($this->site?->estimated_project_budget ?? 0);

        return $budget > 0 ? round($this->totalAllocatedAmount() / $budget * 100, 2) : 0;
    }

    public function remainingAmount(): float
    {
        return round((float) ($this->site?->estimated_project_budget ?? 0) - $this->totalAllocatedAmount(), 2);
    }

    public function remainingPercentage(): float
    {
        $budget = (float) ($this->site?->estimated_project_budget ?? 0);

        return $budget > 0 ? round($this->remainingAmount() / $budget * 100, 2) : 0;
    }
}
