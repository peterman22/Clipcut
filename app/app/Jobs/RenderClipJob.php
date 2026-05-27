<?php

namespace App\Jobs;

use App\Models\Clip;
use App\Models\Video;
use App\Services\CaptionService;
use App\Services\VideoRenderingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class RenderClipJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public int $tries = 2;
    public int $timeout = 600;

    public function __construct(
        public Video $video,
        public Clip $clip
    ) {}

    public function handle(VideoRenderingService $renderer, CaptionService $captions): void
    {
        $this->clip->update(['status' => 'rendering']);
        $this->clip->log('Render job started', 'render');

        try {
            // 1. Render raw 9:16 clip
            $rawPath = $renderer->renderClip($this->video, $this->clip);

            // 2. Generate thumbnail
            $thumbDir  = dirname($rawPath);
            $thumbPath = $thumbDir . '/clip_' . $this->clip->id . '_thumb.jpg';
            $renderer->generateThumbnail($rawPath, $thumbPath);

            // 3. Generate captions ASS file
            $transcript = $this->video->transcript;
            $assPath    = $thumbDir . '/clip_' . $this->clip->id . '.ass';

            if ($transcript) {
                $this->clip->update(['status' => 'captioning']);
                $captions->generateAssFile($this->clip, $transcript, $assPath);

                // 4. Burn captions into clip
                $finalPath = $thumbDir . '/clip_' . $this->clip->id . '_final.mp4';
                $renderer->burnCaptions($rawPath, $assPath, $finalPath);

                // Clean up raw clip to save space
                @unlink($rawPath);
            } else {
                $finalPath = $rawPath;
            }

            $this->clip->update([
                'status'        => 'ready',
                'file_path'     => $finalPath,
                'thumbnail_path'=> $thumbPath,
                'rendered_at'   => now(),
            ]);

            $this->clip->log('Render complete. Queuing metadata generation.', 'render');

            // Check if all clips for this video are done rendering
            $this->checkVideoCompletion();

            GenerateMetadataJob::dispatch($this->video, $this->clip)->onQueue('ai');

        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function failed(Throwable $e): void
    {
        $this->clip->update([
            'status'        => 'failed',
            'error_message' => $e->getMessage(),
        ]);
        $this->clip->log('Render failed: ' . $e->getMessage(), 'render', 'error');
    }

    private function checkVideoCompletion(): void
    {
        $pendingCount = $this->video->clips()
            ->whereIn('status', ['pending', 'rendering', 'captioning'])
            ->count();

        if ($pendingCount === 0) {
            $this->video->update([
                'status'       => 'completed',
                'completed_at' => now(),
            ]);
            $this->video->log('All clips rendered. Pipeline complete.', 'render');
        }
    }
}
