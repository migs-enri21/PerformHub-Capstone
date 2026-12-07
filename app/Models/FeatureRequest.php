<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeatureRequest extends Model
{
    public const TYPE_CATEGORY = 'category';

    public const TYPE_EVENT_TYPE = 'event_type';

    public const TYPE_GENRE = 'genre';

    public const TYPE_SPECIALTY = 'specialty';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const AUTO_DECLINE_AFTER_DAYS = 4;

    protected $fillable = [
        'requester_id',
        'type',
        'name',
        'description',
        'category_id',
        'status',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_CATEGORY => 'Category',
            self::TYPE_EVENT_TYPE => 'Event Type',
            self::TYPE_GENRE => 'Genre',
            self::TYPE_SPECIALTY => 'Specialty',
            default => ucfirst(str_replace('_', ' ', (string) $this->type)),
        };
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
