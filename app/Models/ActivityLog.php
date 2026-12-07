<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public const ACTIONS = ['created', 'updated', 'deleted'];

    protected $fillable = [
        'actor_id',
        'actor_name',
        'description',
        'action',
        'subject_type',
        'subject_id',
    ];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
