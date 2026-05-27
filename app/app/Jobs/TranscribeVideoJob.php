<?php

namespace App\Jobs;

use App\Models\Video;
use App\Services\TranscriptionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class TranscribeVideoJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public int $tries = 2;
    public int $timeout = 3600; // Whisper can be slow on large models

    public function __construct(public Video $video) {}

    public function handle(TranscriptionService $service): void
    {
        $this->video->update(['status' => 'transcribing']);
        $this->video->log('Transcription job started', 'transcribe');

        try {
            $transcript = $service->transcribe($this->video);

            $this->video->update(['status' => 'transcribed']);
            $this->video->log('Transcription complete. Queuing AI analysis.', 'transcribe');

            AnalyzeTranscriptJob::dispatch($this->video, $transcript)->onQueue('ai');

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
        $this->video->log('Transcription failed: ' . $e->getMessage(), 'transcribe', 'error');
    }
}
