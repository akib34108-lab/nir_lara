<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExternalPropertyDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'external_property_id',
        'field_name',
        'field_value',
    ];

    public function externalProperty(): BelongsTo
    {
        return $this->belongsTo(ExternalProperty::class);
    }
}
