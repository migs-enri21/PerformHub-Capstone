<?php

namespace App\Models;

use App\Services\SupabaseStorageService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventPhoto extends Model
{
    protected $fillable = ['event_id','file_path','sort_order',];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function fileUrl(): string
    {
        if (str_starts_with($this->file_path, 'http')) {
            return $this->file_path;
        }

        return (new SupabaseStorageService)->url('organizer-files', $this->file_path);
    }

    public function previewUrl(int $width = 900, int $height = 540): string
    {
        if ($this->isVideo() || str_starts_with($this->file_path, 'http')) {
            return $this->fileUrl();
        }

        return (new SupabaseStorageService)->imageUrl('organizer-files', $this->file_path, $width, $height);
    }

    public function isVideo(): bool
    {
        $path = strtolower($this->file_path);

        return str_ends_with($path, '.mp4') || str_ends_with($path, '.webm');
    }
}
