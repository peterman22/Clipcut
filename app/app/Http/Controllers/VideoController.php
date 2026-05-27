<?php

namespace App\Http\Controllers;

use App\Jobs\DownloadVideoJob;
use App\Models\Video;
use App\Services\YouTubeDownloadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VideoController extends Controller
{
    public function index()
    {
        $videos = Video::latest()->paginate(20);
        return view('videos.index', compact('videos'));
    }

    public function create()
    {
        return view('videos.create');
    }

    public function store(Request $request, YouTubeDownloadService $service): RedirectResponse
    {
        $validated = $request->validate([
            'youtube_url'       => 'required|url',
            'clips_requested'   => 'required|integer|min:1|max:15',
            'clip_min_duration' => 'required|integer|min:10|max:300',
            'clip_max_duration' => 'required|integer|min:15|max:300|gte:clip_min_duration',
        ]);

        $youtubeId = $service->extractYouTubeId($validated['youtube_url']);

        if (! $youtubeId) {
            return back()->withErrors(['youtube_url' => 'Invalid YouTube URL. Could not extract video ID.'])->withInput();
        }

        // Check for existing video
        $existing = Video::where('youtube_id', $youtubeId)->first();
        if ($existing && ! in_array($existing->status, ['failed'])) {
            return redirect()->route('videos.show', $existing)
                ->with('warning', 'This video is already being processed.');
        }

        // Fetch metadata before creating DB record
        try {
            $meta = $service->fetchMetadata($validated['youtube_url']);
        } catch (\Throwable $e) {
            $meta = ['title' => null, 'channel_name' => null, 'duration' => null, 'thumbnail_url' => null, 'raw' => null];
        }

        $video = Video::updateOrCreate(
            ['youtube_id' => $youtubeId],
            [
                'youtube_url'       => $validated['youtube_url'],
                'title'             => $meta['title'],
                'description'       => $meta['description'] ?? null,
                'channel_name'      => $meta['channel_name'],
                'duration'          => $meta['duration'],
                'thumbnail_url'     => $meta['thumbnail_url'],
                'clips_requested'   => $validated['clips_requested'],
                'clip_min_duration' => $validated['clip_min_duration'],
                'clip_max_duration' => $validated['clip_max_duration'],
                'status'            => 'pending',
                'metadata'          => $meta['raw'],
                'error_message'     => null,
            ]
        );

        DownloadVideoJob::dispatch($video)->onQueue('downloads');

        return redirect()->route('videos.show', $video)
            ->with('success', 'Video queued for processing. Pipeline started!');
    }

    public function show(Video $video)
    {
        $video->load(['clips', 'transcript', 'processingLogs']);
        $clips = $video->clips()->orderByDesc('virality_score')->get();
        return view('videos.show', compact('video', 'clips'));
    }

    public function edit(Video $video)
    {
        return view('videos.edit', compact('video'));
    }

    public function update(Request $request, Video $video): RedirectResponse
    {
        $validated = $request->validate([
            'clips_requested'   => 'required|integer|min:1|max:15',
            'clip_min_duration' => 'required|integer|min:10|max:300',
            'clip_max_duration' => 'required|integer|min:15|max:300|gte:clip_min_duration',
        ]);

        $video->update($validated);

        return redirect()->route('videos.show', $video)->with('success', 'Settings updated.');
    }

    public function destroy(Video $video): RedirectResponse
    {
        // Clean up files
        if ($video->file_path && file_exists($video->file_path)) {
            @unlink($video->file_path);
        }
        if ($video->audio_path && file_exists($video->audio_path)) {
            @unlink($video->audio_path);
        }

        $video->delete();

        return redirect()->route('videos.index')->with('success', 'Video deleted.');
    }

    public function retry(Video $video): RedirectResponse
    {
        if (! in_array($video->status, ['failed'])) {
            return back()->with('error', 'Only failed videos can be retried.');
        }

        $video->update(['status' => 'pending', 'error_message' => null]);
        DownloadVideoJob::dispatch($video)->onQueue('downloads');

        return redirect()->route('videos.show', $video)->with('success', 'Video requeued for processing.');
    }
}
