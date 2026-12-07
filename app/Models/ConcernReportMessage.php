<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConcernReportMessage extends Model
{
    protected $fillable = [
        'concern_report_id',
        'sender_id',
        'message',
    ];

    public function concernReport(): BelongsTo
    {
        return $this->belongsTo(ConcernReport::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
