<?php

namespace App\Http\Controllers;

use App\Jobs\RenderClipJob;
use App\Models\Clip;
use App\Models\PostingSchedule;
use App\Models\SocialAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClipController extends Controller
{
    public function index()
    {
        $clips = Clip::with('video')
            ->orderByDesc('virality_score')
            ->paginate(20);
        return view('clips.index', compact('clips'));
    }

    public function show(Clip $clip)
    {
        $clip->load(['video', 'schedules.socialAccount', 'postingLogs.socialAccount']);
        return view('clips.show', compact('clip'));
    }

    public function edit(Clip $clip)
    {
        return view('clips.edit', compact('clip'));
    }

    public function update(Request $request, Clip $clip): RedirectResponse
    {
        $validated = $request->validate([
            'viral_title'       => 'nullable|string|max:100',
            'social_caption'    => 'nullable|string|max:2200',
            'hashtags'          => 'nullable|string',
            'short_description' => 'nullable|string|max:200',
        ]);

        // Parse hashtags from string to array
        if (isset($validated['hashtags'])) {
            $tags = preg_split('/[\s,]+/', $validated['hashtags'], -1, PREG_SPLIT_NO_EMPTY);
            $validated['hashtags'] = array_map(fn($t) => ltrim($t, '#'), $tags);
        }

        $clip->update($validated);

        return redirect()->route('clips.show', $clip)->with('success', 'Clip metadata updated.');
    }

    public function destroy(Clip $clip): RedirectResponse
    {
        $videoId = $clip->video_id;

        if ($clip->file_path && file_exists($clip->file_path)) {
            @unlink($clip->file_path);
        }
        if ($clip->thumbnail_path && file_exists($clip->thumbnail_path)) {
            @unlink($clip->thumbnail_path);
        }

        $clip->delete();

        return redirect()->route('videos.show', $videoId)->with('success', 'Clip deleted.');
    }

    public function rerender(Clip $clip): RedirectResponse
    {
        if (! $clip->video->file_path) {
            return back()->with('error', 'Source video file not found.');
        }

        $clip->update(['status' => 'pending', 'error_message' => null]);
        RenderClipJob::dispatch($clip->video, $clip)->onQueue('rendering');

        return back()->with('success', 'Clip queued for re-rendering.');
    }

    public function scheduleForm(Clip $clip)
    {
        $accounts = SocialAccount::where('is_active', true)->get();
        return view('clips.schedule', compact('clip', 'accounts'));
    }

    public function scheduleStore(Request $request, Clip $clip): RedirectResponse
    {
        $validated = $request->validate([
            'social_account_ids' => 'required|array|min:1',
            'social_account_ids.*' => 'exists:social_accounts,id',
            'interval_hours'     => 'required|integer|min:1|max:168',
            'start_at'           => 'required|date|after:now',
        ]);

        $scheduledAt = \Carbon\Carbon::parse($validated['start_at']);
        $interval    = (int) $validated['interval_hours'];

        foreach ($validated['social_account_ids'] as $i => $accountId) {
            PostingSchedule::create([
                'clip_id'           => $clip->id,
                'social_account_id' => $accountId,
                'scheduled_at'      => $scheduledAt->copy()->addHours($interval * $i),
                'status'            => 'pending',
            ]);
        }

        $clip->update(['status' => 'scheduled']);

        return redirect()->route('clips.show', $clip)->with('success', 'Clip scheduled for posting.');
    }
}
