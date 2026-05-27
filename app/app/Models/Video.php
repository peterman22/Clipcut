<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Video extends Model
{
    protected $fillable = [
        'youtube_url', 'youtube_id', 'title', 'description',
        'channel_name', 'duration', 'thumbnail_url',
        'file_path', 'audio_path', 'file_size',
        'status', 'clips_requested', 'clip_min_duration', 'clip_max_duration',
        'metadata', 'error_message', 'downloaded_at', 'completed_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'downloaded_at' => 'datetime',
        'completed_at' => 'datetime',
        'duration' => 'integer',
        'file_size' => 'integer',
        'clips_requested' => 'integer',
        'clip_min_duration' => 'integer',
        'clip_max_duration' => 'integer',
    ];

    public function transcript(): HasOne
    {
        return $this->hasOne(Transcript::class);
    }

    public function clips(): HasMany
    {
        return $this->hasMany(Clip::class);
    }

    public function processingLogs(): HasMany
    {
        return $this->hasMany(ProcessingLog::class, 'loggable_id')
            ->where('loggable_type', self::class);
    }

    public function isProcessing(): bool
    {
        return in_array($this->status, [
            'downloading', 'transcribing', 'analyzing', 'clipping',
        ]);
    }

    public function log(string $message, string $stage, string $level = 'info', array $context = []): void
    {
        ProcessingLog::create([
            'loggable_type' => self::class,
            'loggable_id' => $this->id,
            'level' => $level,
            'stage' => $stage,
            'message' => $message,
            'context' => $context ?: null,
        ]);
    }

    public function getDurationFormattedAttribute(): string
    {
        if (! $this->duration) {
            return 'Unknown';
        }
        $h = intdiv($this->duration, 3600);
        $m = intdiv($this->duration % 3600, 60);
        $s = $this->duration % 60;
        return $h > 0
            ? sprintf('%d:%02d:%02d', $h, $m, $s)
            : sprintf('%d:%02d', $m, $s);
    }

    public function getFileSizeFormattedAttribute(): string
    {
        if (! $this->file_size) {
            return 'Unknown';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $size = $this->file_size;
        $i = 0;
        while ($size >= 1024 && $i < 3) {
            $size /= 1024;
            $i++;
        }
        return round($size, 2) . ' ' . $units[$i];
    }
}
