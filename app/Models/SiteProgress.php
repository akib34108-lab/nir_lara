<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteProgress extends Model
{
    protected $fillable = [
        'site_id',
        'progress_date',
        'progress_percentage',
        'remarks',
        'created_by',
    ];

    public function site()
    {
        return $this->belongsTo(Sites::class, 'site_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
