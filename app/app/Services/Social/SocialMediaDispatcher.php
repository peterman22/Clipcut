<?php

namespace App\Services\Social;

use App\Models\Clip;
use App\Models\SocialAccount;
use RuntimeException;

class SocialMediaDispatcher
{
    public function post(SocialAccount $account, Clip $clip): array
    {
        return match ($account->platform) {
            'youtube'   => (new YouTubeService())->uploadShort($account, $clip),
            'facebook'  => (new FacebookService())->postReel($account, $clip),
            'instagram' => (new InstagramService())->postReel($account, $clip),
            'tiktok'    => (new TikTokService())->uploadVideo($account, $clip),
            default     => throw new RuntimeException("Unknown platform: {$account->platform}"),
        };
    }
}
