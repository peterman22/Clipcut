<?php

namespace App\Services\Social;

use App\Models\Clip;
use App\Models\SocialAccount;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class InstagramService
{
    private string $graphBase = 'https://graph.facebook.com/v19.0';

    public function postReel(SocialAccount $account, Clip $clip): array
    {
        $igUserId    = $account->account_id;
        $accessToken = $account->access_token;

        if (! $clip->file_path || ! file_exists($clip->file_path)) {
            throw new RuntimeException("Clip file not found: {$clip->file_path}");
        }

        // Instagram requires a publicly accessible video URL
        // For local storage we need to serve the file via a signed URL
        $videoUrl = $this->getPublicVideoUrl($clip);

        $caption = $this->buildCaption($clip);

        // Step 1: Create media container
        $containerResponse = Http::post("{$this->graphBase}/{$igUserId}/media", [
            'media_type'   => 'REELS',
            'video_url'    => $videoUrl,
            'caption'      => $caption,
            'access_token' => $accessToken,
            'share_to_feed'=> true,
        ]);

        if (! $containerResponse->successful()) {
            throw new RuntimeException('Instagram media container failed: ' . $containerResponse->body());
        }

        $creationId = $containerResponse->json('id');

        // Step 2: Poll until ready (video processing)
        $ready = $this->waitForMediaReady($igUserId, $creationId, $accessToken);

        if (! $ready) {
            throw new RuntimeException('Instagram media processing timed out');
        }

        // Step 3: Publish
        $publishResponse = Http::post("{$this->graphBase}/{$igUserId}/media_publish", [
            'creation_id'  => $creationId,
            'access_token' => $accessToken,
        ]);

        if (! $publishResponse->successful()) {
            throw new RuntimeException('Instagram publish failed: ' . $publishResponse->body());
        }

        $mediaId = $publishResponse->json('id');

        return [
            'post_id'  => $mediaId,
            'post_url' => "https://www.instagram.com/p/{$mediaId}/",
            'platform' => 'instagram',
        ];
    }

    private function waitForMediaReady(string $userId, string $creationId, string $token, int $maxAttempts = 20): bool
    {
        for ($i = 0; $i < $maxAttempts; $i++) {
            sleep(6); // Check every 6 seconds
            $status = Http::get("{$this->graphBase}/{$creationId}", [
                'fields'       => 'status_code',
                'access_token' => $token,
            ])->json('status_code');

            if ($status === 'FINISHED') {
                return true;
            }
            if ($status === 'ERROR') {
                return false;
            }
        }
        return false;
    }

    private function getPublicVideoUrl(Clip $clip): string
    {
        // Generate a publicly accessible URL for the clip
        // This requires the APP_URL to be publicly accessible or use a CDN
        $relativePath = str_replace(storage_path('app'), '', $clip->file_path);
        return config('app.url') . '/storage' . $relativePath;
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
