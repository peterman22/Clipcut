<?php

namespace App\Http\Controllers;

use App\Models\Clip;
use App\Models\PostingLog;
use App\Models\PostingSchedule;
use App\Models\ProcessingLog;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_videos'    => Video::count(),
            'total_clips'     => Clip::count(),
            'clips_ready'     => Clip::where('status', 'ready')->count(),
            'clips_posted'    => Clip::where('status', 'posted')->count(),
            'pending_posts'   => PostingSchedule::where('status', 'pending')->count(),
            'failed_posts'    => PostingSchedule::where('status', 'failed')->count(),
        ];

        $recentVideos = Video::latest()->take(5)->get();

        $recentLogs = ProcessingLog::latest()->take(20)->get();

        $upcomingSchedules = PostingSchedule::with(['clip', 'socialAccount'])
            ->where('status', 'pending')
            ->orderBy('scheduled_at')
            ->take(10)
            ->get();

        $recentPosts = PostingLog::with(['clip', 'socialAccount'])
            ->where('status', 'success')
            ->latest('posted_at')
            ->take(10)
            ->get();

        $processingVideos = Video::whereIn('status', [
            'downloading', 'transcribing', 'analyzing', 'clipping',
        ])->get();

        return view('dashboard', compact(
            'stats', 'recentVideos', 'recentLogs',
            'upcomingSchedules', 'recentPosts', 'processingVideos'
        ));
    }

    public function logs(Request $request)
    {
        $query = ProcessingLog::latest();

        if ($request->filled('stage')) {
            $query->where('stage', $request->stage);
        }
        if ($request->filled('level')) {
            $query->where('level', $request->level);
        }

        $logs = $query->paginate(50);

        return view('logs', compact('logs'));
    }
}
