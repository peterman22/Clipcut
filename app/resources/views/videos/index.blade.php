@extends('layouts.clipcut')
@section('title', 'Videos')

@section('content')
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
    <div class="page-title" style="margin:0">🎬 Videos</div>
    <a href="{{ route('videos.create') }}" class="btn btn-primary">＋ New Video</a>
</div>

<div class="card">
    @forelse($videos as $video)
    <div style="display:flex;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid #1a1a1a">
        @if($video->thumbnail_url)
        <img src="{{ $video->thumbnail_url }}" class="thumbnail" style="width:96px;height:54px" alt="">
        @else
        <div class="thumbnail" style="width:96px;height:54px"></div>
        @endif

        <div style="flex:1;min-width:0">
            <div style="font-size:14px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                {{ $video->title ?? $video->youtube_id }}
            </div>
            <div style="font-size:12px;color:#555;margin-top:3px">
                {{ $video->channel_name }} · {{ $video->duration_formatted }} · {{ $video->clips()->count() }} clips
            </div>
            <div style="font-size:11px;color:#444;margin-top:2px">Added {{ $video->created_at->diffForHumans() }}</div>
        </div>

        <div style="display:flex;align-items:center;gap:8px">
            <span class="badge b-{{ $video->status }}">{{ $video->status }}</span>
            <a href="{{ route('videos.show', $video) }}" class="btn btn-secondary btn-sm">View</a>
            @if($video->status === 'failed')
            <form method="POST" action="{{ route('videos.retry', $video) }}" style="display:inline">
                @csrf
                <button class="btn btn-success btn-sm">Retry</button>
            </form>
            @endif
            <form method="POST" action="{{ route('videos.destroy', $video) }}" style="display:inline"
                onsubmit="return confirm('Delete this video and all its clips?')">
                @csrf @method('DELETE')
                <button class="btn btn-danger btn-sm">✕</button>
            </form>
        </div>
    </div>
    @empty
    <div class="empty-state">
        <div class="icon">🎬</div>
        No videos yet.<br>
        <a href="{{ route('videos.create') }}" style="color:#7c3aed;margin-top:8px;display:inline-block">Add your first YouTube video →</a>
    </div>
    @endforelse
</div>

<div style="margin-top:16px">{{ $videos->links() }}</div>
@endsection
