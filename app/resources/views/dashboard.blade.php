@extends('layouts.clipcut')
@section('title', 'Dashboard')

@section('content')
<div class="page-title">⚡ Dashboard</div>

<div class="grid-stats">
    <div class="stat-card">
        <div class="stat-val">{{ $stats['total_videos'] }}</div>
        <div class="stat-lbl">Total Videos</div>
    </div>
    <div class="stat-card">
        <div class="stat-val">{{ $stats['total_clips'] }}</div>
        <div class="stat-lbl">Total Clips</div>
    </div>
    <div class="stat-card">
        <div class="stat-val" style="color:#22c55e">{{ $stats['clips_ready'] }}</div>
        <div class="stat-lbl">Ready to Post</div>
    </div>
    <div class="stat-card">
        <div class="stat-val" style="color:#a855f7">{{ $stats['clips_posted'] }}</div>
        <div class="stat-lbl">Posted</div>
    </div>
    <div class="stat-card">
        <div class="stat-val" style="color:#f59e0b">{{ $stats['pending_posts'] }}</div>
        <div class="stat-lbl">Pending Posts</div>
    </div>
    <div class="stat-card">
        <div class="stat-val" style="color:#ef4444">{{ $stats['failed_posts'] }}</div>
        <div class="stat-lbl">Failed Posts</div>
    </div>
</div>

@if($processingVideos->isNotEmpty())
<div class="section">
    <div class="card">
        <div class="card-header">
            <span style="font-weight:600;color:#29a3e0">⚙ Processing Now</span>
            <span style="font-size:12px;color:#555">Auto-refreshes every 10s</span>
        </div>
        @foreach($processingVideos as $vid)
        <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #1a1a1a">
            <div style="flex:1">
                <div style="font-size:14px;font-weight:500">{{ $vid->title ?? $vid->youtube_id }}</div>
                <div style="font-size:12px;color:#555;margin-top:2px">{{ $vid->youtube_url }}</div>
            </div>
            <span class="badge b-{{ $vid->status }}">{{ $vid->status }}</span>
            <a href="{{ route('videos.show', $vid) }}" class="btn btn-secondary btn-sm">View</a>
        </div>
        @endforeach
    </div>
</div>
@endif

<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
    <div class="card">
        <div class="card-header">
            <span style="font-weight:600">Recent Videos</span>
            <a href="{{ route('videos.index') }}" style="font-size:12px;color:#7c3aed">View all →</a>
        </div>
        @forelse($recentVideos as $vid)
        <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid #1a1a1a">
            @if($vid->thumbnail_url)
            <img src="{{ $vid->thumbnail_url }}" class="thumbnail" alt="">
            @else
            <div class="thumbnail"></div>
            @endif
            <div style="flex:1;min-width:0">
                <div style="font-size:13px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $vid->title ?? $vid->youtube_id }}</div>
                <div style="font-size:11px;color:#555">{{ $vid->clips()->count() }} clips · {{ $vid->duration_formatted }}</div>
            </div>
            <span class="badge b-{{ $vid->status }}">{{ $vid->status }}</span>
        </div>
        @empty
        <div class="empty-state"><div class="icon">🎬</div>No videos yet.<br><a href="{{ route('videos.create') }}" style="color:#7c3aed">Add first video</a></div>
        @endforelse
    </div>

    <div class="card">
        <div class="card-header">
            <span style="font-weight:600">Upcoming Posts</span>
            <a href="{{ route('schedules.index') }}" style="font-size:12px;color:#7c3aed">View all →</a>
        </div>
        @forelse($upcomingSchedules as $schedule)
        <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid #1a1a1a">
            <div style="flex:1;min-width:0">
                <div style="font-size:13px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                    {{ $schedule->clip->viral_title ?? $schedule->clip->title }}
                </div>
                <div style="font-size:11px;color:#555">
                    {{ ucfirst($schedule->socialAccount->platform) }} · {{ $schedule->scheduled_at->diffForHumans() }}
                </div>
            </div>
            <span style="font-size:11px;color:#555">{{ $schedule->scheduled_at->format('M d H:i') }}</span>
        </div>
        @empty
        <div class="empty-state"><div class="icon">📅</div>No upcoming posts.</div>
        @endforelse
    </div>
</div>

<div class="section" style="margin-top:16px">
    <div class="card">
        <div class="card-header">
            <span style="font-weight:600">Recent Activity</span>
            <a href="{{ route('logs') }}" style="font-size:12px;color:#7c3aed">Full logs →</a>
        </div>
        <div style="font-family:monospace;font-size:12px">
            @forelse($recentLogs as $log)
            <div class="log-{{ $log->level }}" style="padding:3px 0;border-bottom:1px solid #181818">
                <span style="color:#333">{{ $log->created_at->format('H:i:s') }}</span>
                <span style="color:#444"> [{{ strtoupper($log->stage) }}]</span>
                {{ $log->message }}
            </div>
            @empty
            <div style="color:#444;padding:8px 0">No activity yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
