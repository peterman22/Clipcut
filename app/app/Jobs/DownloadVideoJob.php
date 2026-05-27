<?php

namespace App\Jobs;

use App\Models\Video;
use App\Services\YouTubeDownloadService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class DownloadVideoJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public int $tries = 3;
    public int $timeout = 1800; // 30 min for large videos

    public function __construct(public Video $video) {}

    public function handle(YouTubeDownloadService $service): void
    {
        $this->video->update(['status' => 'downloading']);
        $this->video->log('Download job started', 'download');

        try {
            $filePath = $service->download($this->video);
            $audioPath = $service->extractAudio($this->video, $filePath);

            $this->video->update([
                'status'        => 'downloaded',
                'file_path'     => $filePath,
                'audio_path'    => $audioPath,
                'file_size'     => filesize($filePath),
                'downloaded_at' => now(),
            ]);

            $this->video->log('Download complete. Queuing transcription.', 'download');

            TranscribeVideoJob::dispatch($this->video)->onQueue('transcription');

        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function failed(Throwable $e): void
    {
        $this->video->update([
            'status'        => 'failed',
            'error_message' => $e->getMessage(),
        ]);
        $this->video->log('Download failed: ' . $e->getMessage(), 'download', 'error');
    }
}
