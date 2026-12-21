<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Milestone extends Model
{
    protected $fillable = [
        'name',
        'sort_order',
    ];

    public function projectMilestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class, 'milestone_id');
    }
}
