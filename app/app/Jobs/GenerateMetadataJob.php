<?php

namespace App\Jobs;

use App\Models\Clip;
use App\Models\Video;
use App\Services\AiClipDetectionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class GenerateMetadataJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public int $tries = 3;
    public int $timeout = 120;

    public function __construct(
        public Video $video,
        public Clip $clip
    ) {}

    public function handle(AiClipDetectionService $ai): void
    {
        $this->clip->log('Generating metadata', 'metadata');

        try {
            $metadata = $ai->generateMetadata($this->clip, $this->video->title ?? '');

            $this->clip->update([
                'viral_title'      => $metadata['viral_title'] ?? $this->clip->title,
                'social_caption'   => $metadata['social_caption'] ?? null,
                'hashtags'         => $metadata['hashtags'] ?? [],
                'short_description'=> $metadata['short_description'] ?? null,
            ]);

            $this->clip->log('Metadata generated successfully', 'metadata');

        } catch (Throwable $e) {
            // Non-fatal: clip is still ready even without metadata
            $this->clip->log('Metadata generation failed: ' . $e->getMessage(), 'metadata', 'warning');
        }
    }
}
