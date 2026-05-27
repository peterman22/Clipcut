<?php

namespace App\Http\Controllers;

use App\Jobs\PostClipJob;
use App\Models\PostingSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index()
    {
        $schedules = PostingSchedule::with(['clip.video', 'socialAccount'])
            ->orderBy('scheduled_at')
            ->paginate(30);

        return view('schedules.index', compact('schedules'));
    }

    public function destroy(PostingSchedule $schedule): RedirectResponse
    {
        $schedule->update(['status' => 'cancelled']);
        return back()->with('success', 'Schedule cancelled.');
    }

    public function dispatchNow(PostingSchedule $schedule): RedirectResponse
    {
        if ($schedule->status !== 'pending') {
            return back()->with('error', 'Only pending schedules can be dispatched.');
        }

        PostClipJob::dispatch($schedule)->onQueue('posting');

        return back()->with('success', 'Post dispatched immediately.');
    }
}
