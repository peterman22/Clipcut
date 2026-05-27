<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Clip extends Model
{
    protected $fillable = [
        'video_id', 'title', 'start_time', 'end_time', 'duration',
        'file_path', 'thumbnail_path', 'virality_score', 'clip_type',
        'ai_reasoning', 'caption_style', 'social_caption', 'hashtags',
        'viral_title', 'short_description', 'status', 'error_message', 'rendered_at',
    ];

    protected $casts = [
        'start_time' => 'float',
        'end_time' => 'float',
        'duration' => 'integer',
        'virality_score' => 'float',
        'hashtags' => 'array',
        'rendered_at' => 'datetime',
    ];

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(PostingSchedule::class);
    }

    public function postingLogs(): HasMany
    {
        return $this->hasMany(PostingLog::class);
    }

    public function processingLogs(): HasMany
    {
        return $this->hasMany(ProcessingLog::class, 'loggable_id')
            ->where('loggable_type', self::class);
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

    public function getHashtagsStringAttribute(): string
    {
        return collect($this->hashtags ?? [])->map(fn($h) => '#' . ltrim($h, '#'))->implode(' ');
    }

    public function getDurationFormattedAttribute(): string
    {
        $m = intdiv($this->duration ?? 0, 60);
        $s = ($this->duration ?? 0) % 60;
        return sprintf('%d:%02d', $m, $s);
    }
}
