<?php

use App\Jobs\PostClipJob;
use App\Models\PostingSchedule;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ─── Posting scheduler ───────────────────────────────────────────────────────
// Runs every minute. Dispatches any posting schedules that are due.
Schedule::call(function () {
    $due = PostingSchedule::where('status', 'pending')
        ->where('scheduled_at', '<=', now())
        ->where(function ($q) {
            $q->whereNull('last_attempted_at')
              ->orWhereRaw('attempts < max_attempts');
        })
        ->with(['clip', 'socialAccount'])
        ->get();

    foreach ($due as $schedule) {
        PostClipJob::dispatch($schedule)->onQueue('posting');
        logger()->info("Dispatched posting schedule #{$schedule->id} for clip #{$schedule->clip_id}");
    }
})->everyMinute()->name('dispatch-due-posts')->withoutOverlapping();
