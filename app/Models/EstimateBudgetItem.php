<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EstimateBudgetItem extends Model
{
    protected $fillable = [
        'category_id',
        'estimated_amount',
    ];

    protected $casts = [
        'estimated_amount' => 'decimal:2',
    ];

    public function estimateBudget(): BelongsTo
    {
        return $this->belongsTo(EstimateBudget::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BudgetCategory::class, 'category_id');
    }

    public function percentageOf(float $budget): float
    {
        return $budget > 0 ? round((float) $this->estimated_amount / $budget * 100, 2) : 0;
    }
}
