<?php

namespace App\Jobs;

use App\Models\PostingLog;
use App\Models\PostingSchedule;
use App\Services\Social\SocialMediaDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class PostClipJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public int $tries = 1; // schedule.max_attempts controls retry logic
    public int $timeout = 300;

    public function __construct(public PostingSchedule $schedule) {}

    public function handle(SocialMediaDispatcher $dispatcher): void
    {
        $schedule = $this->schedule;
        $schedule->update([
            'status'            => 'processing',
            'attempts'          => $schedule->attempts + 1,
            'last_attempted_at' => now(),
        ]);

        try {
            $result = $dispatcher->post(
                $schedule->socialAccount,
                $schedule->clip
            );

            $schedule->update(['status' => 'posted']);
            $schedule->clip->update(['status' => 'posted']);

            PostingLog::create([
                'posting_schedule_id' => $schedule->id,
                'clip_id'             => $schedule->clip_id,
                'social_account_id'   => $schedule->social_account_id,
                'status'              => 'success',
                'platform_post_id'    => $result['post_id'] ?? null,
                'platform_post_url'   => $result['post_url'] ?? null,
                'api_response'        => $result,
                'posted_at'           => now(),
            ]);

        } catch (Throwable $e) {
            $willRetry = $schedule->attempts < $schedule->max_attempts;

            $schedule->update([
                'status'        => $willRetry ? 'pending' : 'failed',
                'error_message' => $e->getMessage(),
            ]);

            PostingLog::create([
                'posting_schedule_id' => $schedule->id,
                'clip_id'             => $schedule->clip_id,
                'social_account_id'   => $schedule->social_account_id,
                'status'              => 'failed',
                'error_message'       => $e->getMessage(),
                'posted_at'           => now(),
            ]);

            if ($willRetry) {
                throw $e; // Let queue retry
            }
        }
    }
}
