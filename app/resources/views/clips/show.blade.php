@extends('layouts.clipcut')
@section('title', $clip->viral_title ?? $clip->title)

@section('content')
<div style="display:flex;align-items:center;gap:12px;margin-bottom:20px">
    <a href="{{ route('videos.show', $clip->video) }}" style="color:#555">← Video</a>
    <div class="page-title" style="margin:0;flex:1">{{ $clip->viral_title ?? $clip->title }}</div>
    <span class="badge b-{{ $clip->status }}" style="font-size:13px;padding:4px 12px">{{ $clip->status }}</span>
</div>

<div style="display:grid;grid-template-columns:1fr 2fr;gap:16px">

    {{-- Left: preview + actions --}}
    <div>
        <div class="card" style="margin-bottom:12px">
            @if($clip->thumbnail_path && file_exists($clip->thumbnail_path))
            <div style="background:#0d0d0d;border-radius:6px;overflow:hidden;aspect-ratio:9/16;display:flex;align-items:center;justify-content:center">
                <img src="{{ asset('storage/clips/' . $clip->video->youtube_id . '/' . basename($clip->thumbnail_path)) }}"
                     style="max-width:100%;max-height:400px;object-fit:contain" alt="">
            </div>
            @else
            <div style="background:#0d0d0d;border-radius:6px;aspect-ratio:9/16;max-height:300px;display:flex;align-items:center;justify-content:center;color:#333;font-size:40px">✂</div>
            @endif

            <div style="margin-top:12px;display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:12px">
                <div style="background:#0d0d0d;border-radius:6px;padding:8px;text-align:center">
                    <div style="color:#555">Duration</div>
                    <div style="font-weight:600">{{ $clip->duration_formatted }}</div>
                </div>
                <div style="background:#0d0d0d;border-radius:6px;padding:8px;text-align:center">
                    <div style="color:#555">Virality</div>
                    <div style="font-weight:600;color:#22c55e">{{ $clip->virality_score ? number_format($clip->virality_score, 1) : '–' }}</div>
                </div>
                <div style="background:#0d0d0d;border-radius:6px;padding:8px;text-align:center">
                    <div style="color:#555">Type</div>
                    <div style="font-weight:600">{{ $clip->clip_type ?? '–' }}</div>
                </div>
                <div style="background:#0d0d0d;border-radius:6px;padding:8px;text-align:center">
                    <div style="color:#555">Timestamps</div>
                    <div style="font-weight:600;font-size:11px">{{ number_format($clip->start_time, 1) }}s – {{ number_format($clip->end_time, 1) }}s</div>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom:12px">
            <div style="font-weight:600;margin-bottom:10px;font-size:13px">Actions</div>
            <div style="display:flex;flex-direction:column;gap:8px">
                @if($clip->status === 'ready')
                <a href="{{ route('clips.schedule', $clip) }}" class="btn btn-primary" style="justify-content:center">📅 Schedule Post</a>
                @endif
                @if($clip->file_path && file_exists($clip->file_path))
                <a href="{{ asset('storage/clips/' . $clip->video->youtube_id . '/' . basename($clip->file_path)) }}"
                   download class="btn btn-secondary" style="justify-content:center">⬇ Download Clip</a>
                @endif
                <form method="POST" action="{{ route('clips.rerender', $clip) }}">
                    @csrf
                    <button class="btn btn-secondary" style="width:100%;justify-content:center">↺ Re-render</button>
                </form>
                <form method="POST" action="{{ route('clips.destroy', $clip) }}"
                    onsubmit="return confirm('Delete this clip?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger" style="width:100%;justify-content:center">✕ Delete</button>
                </form>
            </div>
        </div>

        @if($clip->ai_reasoning)
        <div class="card">
            <div style="font-weight:600;margin-bottom:8px;font-size:13px">🤖 AI Reasoning</div>
            <div style="font-size:12px;color:#888;line-height:1.6">{{ $clip->ai_reasoning }}</div>
        </div>
        @endif
    </div>

    {{-- Right: metadata --}}
    <div>
        <div class="card" style="margin-bottom:12px">
            <div class="card-header">
                <span style="font-weight:600">Metadata</span>
                <a href="{{ route('clips.edit', $clip) }}" class="btn btn-secondary btn-sm">✏ Edit</a>
            </div>

            <div class="form-group">
                <label class="form-label">Viral Title</label>
                <div style="background:#0d0d0d;border:1px solid #1e1e1e;border-radius:6px;padding:10px;font-size:14px">
                    {{ $clip->viral_title ?? '–' }}
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Social Caption</label>
                <div style="background:#0d0d0d;border:1px solid #1e1e1e;border-radius:6px;padding:10px;font-size:13px;white-space:pre-wrap;line-height:1.5">{{ $clip->social_caption ?? '–' }}</div>
            </div>

            <div class="form-group">
                <label class="form-label">Hashtags</label>
                <div style="display:flex;flex-wrap:wrap;gap:6px">
                    @foreach($clip->hashtags ?? [] as $tag)
                    <span style="background:#1a0040;color:#a855f7;padding:2px 8px;border-radius:4px;font-size:12px">#{{ $tag }}</span>
                    @endforeach
                    @if(empty($clip->hashtags)) <span style="color:#555;font-size:13px">None</span> @endif
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Short Description</label>
                <div style="background:#0d0d0d;border:1px solid #1e1e1e;border-radius:6px;padding:10px;font-size:13px">
                    {{ $clip->short_description ?? '–' }}
                </div>
            </div>
        </div>

        {{-- Posting history --}}
        @if($clip->postingLogs->isNotEmpty())
        <div class="card" style="margin-bottom:12px">
            <div style="font-weight:600;margin-bottom:12px">Posting History</div>
            <table class="table">
                <thead><tr><th>Platform</th><th>Status</th><th>Posted</th><th>Link</th></tr></thead>
                <tbody>
                    @foreach($clip->postingLogs as $log)
                    <tr>
                        <td>{{ ucfirst($log->socialAccount->platform) }}</td>
                        <td><span class="badge b-{{ $log->status }}">{{ $log->status }}</span></td>
                        <td style="font-size:12px;color:#555">{{ $log->posted_at?->format('M d, H:i') ?? '–' }}</td>
                        <td>
                            @if($log->platform_post_url)
                            <a href="{{ $log->platform_post_url }}" target="_blank" style="color:#7c3aed;font-size:12px">View →</a>
                            @else – @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        {{-- Schedules --}}
        @if($clip->schedules->isNotEmpty())
        <div class="card">
            <div style="font-weight:600;margin-bottom:12px">Scheduled Posts</div>
            <table class="table">
                <thead><tr><th>Platform</th><th>Scheduled</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach($clip->schedules as $s)
                    <tr>
                        <td>{{ ucfirst($s->socialAccount->platform) }} – {{ $s->socialAccount->account_name }}</td>
                        <td style="font-size:12px;color:#555">{{ $s->scheduled_at->format('M d Y, H:i') }}</td>
                        <td><span class="badge b-{{ $s->status }}">{{ $s->status }}</span></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>
@endsection
