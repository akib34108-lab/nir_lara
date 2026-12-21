<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Training extends Model
{
    protected $fillable = ['title', 'provider', 'category', 'starts_on', 'ends_on', 'mandatory', 'description', 'created_by'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'mandatory' => 'boolean',
        ];
    }

    public function records(): HasMany
    {
        return $this->hasMany(TrainingRecord::class);
    }
}
