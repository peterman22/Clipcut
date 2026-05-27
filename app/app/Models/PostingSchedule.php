<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PostingSchedule extends Model
{
    protected $fillable = [
        'clip_id', 'social_account_id', 'scheduled_at',
        'status', 'attempts', 'max_attempts',
        'last_attempted_at', 'error_message',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'last_attempted_at' => 'datetime',
        'attempts' => 'integer',
        'max_attempts' => 'integer',
    ];

    public function clip(): BelongsTo
    {
        return $this->belongsTo(Clip::class);
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }

    public function postingLog(): HasOne
    {
        return $this->hasOne(PostingLog::class);
    }

    public function isDue(): bool
    {
        return $this->scheduled_at->isPast() && $this->status === 'pending';
    }

    public function hasRetriesLeft(): bool
    {
        return $this->attempts < $this->max_attempts;
    }
}
