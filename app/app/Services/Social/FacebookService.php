<?php

namespace App\Services\Social;

use App\Models\Clip;
use App\Models\SocialAccount;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FacebookService
{
    private string $graphBase = 'https://graph.facebook.com/v19.0';

    public function postReel(SocialAccount $account, Clip $clip): array
    {
        $extraData  = $account->extra_data ?? [];
        $pageId     = $extraData['page_id'] ?? $account->account_id;
        $pageToken  = $extraData['page_token'] ?? $account->access_token;

        if (! $clip->file_path || ! file_exists($clip->file_path)) {
            throw new RuntimeException("Clip file not found: {$clip->file_path}");
        }

        // Step 1: Initialize upload session
        $fileSize = filesize($clip->file_path);

        $initResponse = Http::post("{$this->graphBase}/{$pageId}/video_reels", [
            'upload_phase' => 'start',
            'access_token' => $pageToken,
        ]);

        if (! $initResponse->successful()) {
            throw new RuntimeException('Facebook Reels init failed: ' . $initResponse->body());
        }

        $videoId   = $initResponse->json('video_id');
        $uploadUrl = $initResponse->json('upload_url');

        // Step 2: Upload video bytes
        $uploadResponse = Http::withHeaders([
            'Authorization'       => 'OAuth ' . $pageToken,
            'offset'              => '0',
            'file_size'           => (string) $fileSize,
        ])->attach('video_file_chunk', file_get_contents($clip->file_path), 'clip.mp4')
          ->post($uploadUrl);

        if (! $uploadResponse->successful()) {
            throw new RuntimeException('Facebook upload failed: ' . $uploadResponse->body());
        }

        // Step 3: Publish
        $description = $this->buildCaption($clip);

        $publishResponse = Http::post("{$this->graphBase}/{$pageId}/video_reels", [
            'upload_phase'  => 'finish',
            'video_id'      => $videoId,
            'access_token'  => $pageToken,
            'video_state'   => 'PUBLISHED',
            'description'   => $description,
        ]);

        if (! $publishResponse->successful()) {
            throw new RuntimeException('Facebook publish failed: ' . $publishResponse->body());
        }

        return [
            'post_id'  => $videoId,
            'post_url' => "https://www.facebook.com/reel/{$videoId}",
            'platform' => 'facebook',
        ];
    }

    private function buildCaption(Clip $clip): string
    {
        $parts = [];
        if ($clip->social_caption) {
            $parts[] = $clip->social_caption;
        }
        if ($clip->hashtags) {
            $parts[] = $clip->hashtags_string;
        }
        return implode("\n\n", $parts);
    }
}
