<?php

namespace App\Jobs;

use App\Models\Clip;
use App\Models\Transcript;
use App\Models\Video;
use App\Services\AiClipDetectionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class AnalyzeTranscriptJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300;

    public function __construct(
        public Video $video,
        public Transcript $transcript
    ) {}

    public function handle(AiClipDetectionService $ai): void
    {
        $this->video->update(['status' => 'analyzing']);

        try {
            $clipData = $ai->detectClips($this->video, $this->transcript);

            foreach ($clipData as $data) {
                $duration = (int) round(($data['end_time'] ?? 0) - ($data['start_time'] ?? 0));

                Clip::create([
                    'video_id'      => $this->video->id,
                    'title'         => $data['title'] ?? 'Untitled Clip',
                    'start_time'    => $data['start_time'] ?? 0,
                    'end_time'      => $data['end_time'] ?? 30,
                    'duration'      => $duration,
                    'virality_score'=> $data['virality_score'] ?? 5.0,
                    'clip_type'     => $data['clip_type'] ?? 'highlight',
                    'ai_reasoning'  => $data['ai_reasoning'] ?? null,
                    'status'        => 'pending',
                ]);
            }

            $this->video->update(['status' => 'analyzed']);
            $this->video->log(count($clipData) . ' clips created. Queuing rendering.', 'analyze');

            // Dispatch render jobs for each clip
            foreach ($this->video->clips as $clip) {
                RenderClipJob::dispatch($this->video, $clip)->onQueue('rendering');
            }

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
        $this->video->log('AI analysis failed: ' . $e->getMessage(), 'analyze', 'error');
    }
}
