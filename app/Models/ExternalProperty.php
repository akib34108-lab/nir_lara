<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExternalProperty extends Model
{
    use HasFactory, SoftDeletes;

    public const CATEGORIES = [
        'Garden',
        'Parking Area',
        'Road & Pathway',
        'Playground',
        'Swimming Pool',
        'Open Space',
        'Commercial Space',
        'Security Room',
        'Generator Room',
        'Pump House',
        'Utility Area',
        'Waste Management Area',
        'Sports Area',
        'Community Space',
        'Other',
    ];

    protected $fillable = [
        'site_id',
        'property_code',
        'property_name',
        'category',
        'area',
        'area_unit',
        'length',
        'width',
        'dimension_unit',
        'location',
        'status',
        'created_by',
        'updated_by',
        'document_title',
        'document_type',
        'file_path',
        'description',
    ];

    protected $casts = [
        'area' => 'decimal:2',
        'length' => 'decimal:2',
        'width' => 'decimal:2',
        'status' => 'integer',
    ];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Sites::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(ExternalPropertyDetail::class);
    }
}
