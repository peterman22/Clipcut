<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostingLog extends Model
{
    protected $fillable = [
        'posting_schedule_id', 'clip_id', 'social_account_id',
        'status', 'platform_post_id', 'platform_post_url',
        'api_response', 'error_message', 'posted_at',
    ];

    protected $casts = [
        'api_response' => 'array',
        'posted_at' => 'datetime',
    ];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(PostingSchedule::class, 'posting_schedule_id');
    }

    public function clip(): BelongsTo
    {
        return $this->belongsTo(Clip::class);
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }
}
