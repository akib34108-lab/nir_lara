<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteMilestone extends Model
{
    protected $fillable = [
        'site_id',
        'milestone_id',
        'milestone_name',
        'percentage',
        'status',
        'completed_date',
        'created_by',
    ];

    protected $casts = [
        'completed_date' => 'date',
    ];

    public function site()
    {
        return $this->belongsTo(Sites::class, 'site_id');
    }

    public function milestone()
    {
        return $this->belongsTo(Milestone::class);
    }
}
