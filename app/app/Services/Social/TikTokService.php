<?php

namespace App\Services\Social;

use App\Models\Clip;
use App\Models\SocialAccount;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TikTokService
{
    private string $apiBase = 'https://open.tiktokapis.com/v2';

    public function uploadVideo(SocialAccount $account, Clip $clip): array
    {
        $token = $account->access_token;

        if (! $clip->file_path || ! file_exists($clip->file_path)) {
            throw new RuntimeException("Clip file not found: {$clip->file_path}");
        }

        $fileSize = filesize($clip->file_path);

        // Step 1: Initialize upload
        $initResponse = Http::withToken($token)
            ->post("{$this->apiBase}/post/publish/video/init/", [
                'post_info' => [
                    'title'         => substr($clip->viral_title ?? $clip->title, 0, 150),
                    'privacy_level' => 'PUBLIC_TO_EVERYONE',
                    'disable_duet'  => false,
                    'disable_comment' => false,
                    'disable_stitch'  => false,
                ],
                'source_info' => [
                    'source'          => 'FILE_UPLOAD',
                    'video_size'      => $fileSize,
                    'chunk_size'      => $fileSize,
                    'total_chunk_count' => 1,
                ],
            ]);

        if (! $initResponse->successful()) {
            throw new RuntimeException('TikTok upload init failed: ' . $initResponse->body());
        }

        $publishId = $initResponse->json('data.publish_id');
        $uploadUrl = $initResponse->json('data.upload_url');

        // Step 2: Upload video chunk
        $uploadResponse = Http::withHeaders([
            'Content-Range' => "bytes 0-" . ($fileSize - 1) . "/{$fileSize}",
            'Content-Type'  => 'video/mp4',
        ])->withBody(file_get_contents($clip->file_path), 'video/mp4')
          ->put($uploadUrl);

        if (! $uploadResponse->successful() && $uploadResponse->status() !== 206) {
            throw new RuntimeException('TikTok chunk upload failed: ' . $uploadResponse->body());
        }

        // Step 3: Check status
        $statusResponse = Http::withToken($token)
            ->post("{$this->apiBase}/post/publish/status/fetch/", [
                'publish_id' => $publishId,
            ]);

        return [
            'post_id'  => $publishId,
            'post_url' => null, // TikTok does not return URL immediately
            'platform' => 'tiktok',
        ];
    }
}
