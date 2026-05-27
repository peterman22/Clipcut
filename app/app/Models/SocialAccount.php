<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SocialAccount extends Model
{
    protected $fillable = [
        'platform', 'account_name', 'account_id',
        'access_token', 'refresh_token', 'token_expires_at',
        'extra_data', 'is_active',
    ];

    protected $casts = [
        'extra_data' => 'array',
        'is_active' => 'boolean',
        'token_expires_at' => 'datetime',
    ];

    protected $hidden = ['access_token', 'refresh_token'];

    public function postingSchedules(): HasMany
    {
        return $this->hasMany(PostingSchedule::class);
    }

    public function postingLogs(): HasMany
    {
        return $this->hasMany(PostingLog::class);
    }

    public function isTokenExpired(): bool
    {
        return $this->token_expires_at && $this->token_expires_at->isPast();
    }

    public function getPlatformIconAttribute(): string
    {
        return match ($this->platform) {
            'youtube'   => 'fab fa-youtube',
            'facebook'  => 'fab fa-facebook',
            'instagram' => 'fab fa-instagram',
            'tiktok'    => 'fab fa-tiktok',
            default     => 'fas fa-globe',
        };
    }
}
