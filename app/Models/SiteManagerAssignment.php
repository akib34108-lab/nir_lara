<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteManagerAssignment extends Model
{
    protected $fillable = ['site_id', 'user_id', 'starts_on', 'ends_on', 'assigned_by'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Sites::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
