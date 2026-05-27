<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transcript extends Model
{
    protected $fillable = [
        'video_id', 'full_text', 'segments', 'words',
        'language', 'whisper_model', 'processing_time',
    ];

    protected $casts = [
        'segments' => 'array',
        'words' => 'array',
        'processing_time' => 'float',
    ];

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function toTimestampedText(): string
    {
        if (! $this->segments) {
            return $this->full_text ?? '';
        }

        return collect($this->segments)
            ->map(fn($seg) => sprintf(
                '[%s - %s] %s',
                $this->formatTime($seg['start'] ?? 0),
                $this->formatTime($seg['end'] ?? 0),
                trim($seg['text'] ?? '')
            ))
            ->implode("\n");
    }

    private function formatTime(float $seconds): string
    {
        $m = intdiv((int) $seconds, 60);
        $s = $seconds % 60;
        return sprintf('%02d:%05.2f', $m, $s);
    }
}
