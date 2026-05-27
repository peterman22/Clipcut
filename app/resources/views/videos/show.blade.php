@extends('layouts.clipcut')
@section('title', $video->title ?? 'Video')

@section('content')
<div style="display:flex;align-items:center;gap:12px;margin-bottom:20px">
    <a href="{{ route('videos.index') }}" style="color:#555">← Videos</a>
    <div class="page-title" style="margin:0;flex:1">{{ $video->title ?? $video->youtube_id }}</div>
    <span class="badge b-{{ $video->status }}" style="font-size:13px;padding:4px 12px">{{ $video->status }}</span>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:16px;margin-bottom:20px">
    {{-- Video info --}}
    <div class="card">
        <div style="display:flex;gap:16px">
            @if($video->thumbnail_url)
            <img src="{{ $video->thumbnail_url }}" style="width:180px;height:101px;border-radius:6px;object-fit:cover" alt="">
            @endif
            <div>
                <div style="font-size:16px;font-weight:600;margin-bottom:8px">{{ $video->title ?? 'No title' }}</div>
                <div style="font-size:13px;color:#666">
                    <div>📺 {{ $video->channel_name ?? '–' }}</div>
                    <div style="margin-top:4px">⏱ {{ $video->duration_formatted }}</div>
                    <div style="margin-top:4px">💾 {{ $video->file_size_formatted }}</div>
                    <div style="margin-top:4px">🔗 <a href="{{ $video->youtube_url }}" target="_blank" style="color:#7c3aed">{{ $video->youtube_url }}</a></div>
                </div>
                <div style="margin-top:12px;display:flex;gap:8px">
                    <a href="{{ $video->youtube_url }}" target="_blank" class="btn btn-secondary btn-sm">Watch on YouTube</a>
                    @if($video->status === 'failed')
                    <form method="POST" action="{{ route('videos.retry', $video) }}">
                        @csrf <button class="btn btn-success btn-sm">↺ Retry Pipeline</button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Pipeline status --}}
    <div class="card">
        <div style="font-weight:600;margin-bottom:12px">Pipeline Status</div>
        @php
        $stages = [
            'downloading' => 'Download',
            'transcribing' => 'Transcribe',
            'analyzing' => 'AI Analysis',
            'clipping' => 'Render Clips',
            'completed' => 'Complete',
        ];
        $statusOrder = ['pending', 'downloading', 'downloaded', 'transcribing', 'transcribed', 'analyzing', 'analyzed', 'clipping', 'completed', 'failed'];
        $currentIdx = array_search($video->status, $statusOrder);
        @endphp
        @foreach($stages as $key => $label)
        @php
        $stageIdx = array_search($key, $statusOrder);
        $done = $currentIdx > $stageIdx;
        $active = $currentIdx === $stageIdx || ($key === 'downloading' && in_array($video->status, ['downloading', 'downloaded']));
        @endphp
        <div style="display:flex;align-items:center;gap:10px;padding:6px 0">
            <div style="width:18px;height:18px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:10px;
                {{ $done ? 'background:#166534;color:#22c55e' : ($active ? 'background:#1e3a5f;color:#29a3e0' : 'background:#1a1a1a;color:#444') }}">
                {{ $done ? '✓' : ($active ? '●' : '○') }}
            </div>
            <span style="font-size:13px;{{ $done ? 'color:#22c55e' : ($active ? 'color:#29a3e0' : 'color:#555') }}">{{ $label }}</span>
        </div>
        @endforeach
        @if($video->error_message)
        <div style="margin-top:10px;padding:8px;background:#1f0000;border-radius:6px;font-size:12px;color:#ef4444">
            {{ $video->error_message }}
        </div>
        @endif
    </div>
</div>

{{-- Clips --}}
<div class="section">
    <div style="font-size:16px;font-weight:600;margin-bottom:14px">
        Clips ({{ $clips->count() }})
    </div>

    @if($clips->isEmpty())
    <div class="card">
        <div class="empty-state">
            <div class="icon">✂</div>
            @if(in_array($video->status, ['pending', 'downloading', 'downloaded', 'transcribing', 'transcribed', 'analyzing']))
            Clips will appear once AI analysis completes.
            @else
            No clips generated yet.
            @endif
        </div>
    </div>
    @else
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px">
        @foreach($clips as $clip)
        <div class="card" style="padding:0;overflow:hidden">
            @if($clip->thumbnail_path && file_exists($clip->thumbnail_path))
            <img src="{{ asset('storage/clips/' . basename(dirname($clip->thumbnail_path)) . '/' . basename($clip->thumbnail_path)) }}"
                 style="width:100%;aspect-ratio:9/16;object-fit:cover;max-height:200px" alt="">
            @else
            <div style="width:100%;height:120px;background:#0d0d0d;display:flex;align-items:center;justify-content:center;color:#333;font-size:30px">✂</div>
            @endif
            <div style="padding:12px">
                <div style="font-size:13px;font-weight:600;margin-bottom:4px">{{ $clip->viral_title ?? $clip->title }}</div>
                <div style="font-size:11px;color:#555;margin-bottom:8px">
                    {{ $clip->duration_formatted }} · {{ $clip->clip_type }}
                    @if($clip->virality_score)
                    · <span class="virality {{ $clip->virality_score >= 7 ? 'v-high' : ($clip->virality_score >= 4 ? 'v-mid' : 'v-low') }}">
                        ⚡ {{ number_format($clip->virality_score, 1) }}
                    </span>
                    @endif
                </div>
                <div style="display:flex;align-items:center;gap:6px">
                    <span class="badge b-{{ $clip->status }}">{{ $clip->status }}</span>
                    <a href="{{ route('clips.show', $clip) }}" class="btn btn-secondary btn-sm" style="margin-left:auto">View</a>
                    @if($clip->status === 'ready')
                    <a href="{{ route('clips.schedule', $clip) }}" class="btn btn-primary btn-sm">Schedule</a>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>

{{-- Processing logs --}}
<div class="section">
    <div class="card">
        <div class="card-header">
            <span style="font-weight:600">Processing Logs</span>
        </div>
        <div style="font-family:monospace;font-size:12px;max-height:300px;overflow-y:auto">
            @forelse($processingLogs as $log)
            <div class="log-{{ $log->level }}" style="padding:3px 0;border-bottom:1px solid #181818">
                <span style="color:#333">{{ $log->created_at->format('H:i:s') }}</span>
                <span style="color:#444"> [{{ strtoupper($log->stage) }}]</span>
                {{ $log->message }}
            </div>
            @empty
            <div style="color:#444;padding:8px 0">No logs yet.</div>
            @endforelse
        </div>
    </div>
</div>

@php $processingVideos = collect([$video])->filter(fn($v) => $v->isProcessing()); @endphp
@endsection
