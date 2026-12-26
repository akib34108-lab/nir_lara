<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactInquiry extends Model
{
    public const STATUS_NEW = 1;
    public const STATUS_READ = 2;
    public const STATUS_REPLIED = 3;
    public const STATUS_CLOSED = 4;

    public const STATUS_LABELS = [
        self::STATUS_NEW => 'New',
        self::STATUS_READ => 'Read',
        self::STATUS_REPLIED => 'Replied',
        self::STATUS_CLOSED => 'Closed',
    ];

    public const STATUS_BADGE_COLORS = [
        self::STATUS_NEW => 'info',
        self::STATUS_READ => 'primary',
        self::STATUS_REPLIED => 'success',
        self::STATUS_CLOSED => 'secondary',
    ];

    protected $fillable = [
        'name',
        'email',
        'subject',
        'message',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
        ];
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? 'Unknown';
    }

    public function statusBadgeColor(): string
    {
        return self::STATUS_BADGE_COLORS[$this->status] ?? 'secondary';
    }
}
