<?php

namespace App\Services\Social;

use App\Models\Clip;
use App\Models\SocialAccount;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class YouTubeService
{
    private string $uploadUrl = 'https://www.googleapis.com/upload/youtube/v3/videos';
    private string $apiBase   = 'https://www.googleapis.com/youtube/v3';

    public function uploadShort(SocialAccount $account, Clip $clip): array
    {
        $token = $this->getValidToken($account);

        if (! $clip->file_path || ! file_exists($clip->file_path)) {
            throw new RuntimeException("Clip file not found: {$clip->file_path}");
        }

        // Step 1: Init resumable upload
        $title       = $clip->viral_title ?? $clip->title;
        $description = $this->buildDescription($clip);
        $tags        = $clip->hashtags ?? [];

        $initResponse = Http::withToken($token)
            ->withHeaders(['X-Upload-Content-Type' => 'video/mp4'])
            ->post($this->uploadUrl . '?uploadType=resumable&part=snippet,status', [
                'snippet' => [
                    'title'       => $title,
                    'description' => $description,
                    'tags'        => $tags,
                    'categoryId'  => '22', // People & Blogs
                ],
                'status' => [
                    'privacyStatus'           => 'public',
                    'selfDeclaredMadeForKids' => false,
                ],
            ]);

        if (! $initResponse->successful()) {
            throw new RuntimeException('YouTube upload init failed: ' . $initResponse->body());
        }

        $uploadUri = $initResponse->header('Location');

        // Step 2: Upload file
        $fileContent = file_get_contents($clip->file_path);
        $fileSize    = filesize($clip->file_path);

        $uploadResponse = Http::withToken($token)
            ->withHeaders([
                'Content-Type'   => 'video/mp4',
                'Content-Length' => $fileSize,
            ])
            ->put($uploadUri, $fileContent);

        if (! $uploadResponse->successful()) {
            throw new RuntimeException('YouTube file upload failed: ' . $uploadResponse->body());
        }

        $videoId = $uploadResponse->json('id');

        return [
            'post_id'  => $videoId,
            'post_url' => "https://www.youtube.com/shorts/{$videoId}",
            'platform' => 'youtube',
        ];
    }

    private function buildDescription(Clip $clip): string
    {
        $parts = [];

        if ($clip->short_description) {
            $parts[] = $clip->short_description;
        }

        if ($clip->social_caption) {
            $parts[] = $clip->social_caption;
        }

        if ($clip->hashtags) {
            $parts[] = $clip->hashtags_string;
        }

        return implode("\n\n", $parts);
    }

    private function getValidToken(SocialAccount $account): string
    {
        if ($account->isTokenExpired() && $account->refresh_token) {
            $this->refreshToken($account);
        }

        return $account->access_token;
    }

    private function refreshToken(SocialAccount $account): void
    {
        $response = Http::post('https://oauth2.googleapis.com/token', [
            'client_id'     => config('clipcut.youtube_client_id'),
            'client_secret' => config('clipcut.youtube_client_secret'),
            'refresh_token' => $account->refresh_token,
            'grant_type'    => 'refresh_token',
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('YouTube token refresh failed: ' . $response->body());
        }

        $account->update([
            'access_token'     => $response->json('access_token'),
            'token_expires_at' => now()->addSeconds($response->json('expires_in', 3600)),
        ]);
    }
}
