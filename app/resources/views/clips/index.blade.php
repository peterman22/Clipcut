@extends('layouts.clipcut')
@section('title', 'Clips')

@section('content')
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
    <div class="page-title" style="margin:0">✂ Clips</div>
</div>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>Clip</th>
                <th>From Video</th>
                <th>Duration</th>
                <th>Virality</th>
                <th>Type</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse($clips as $clip)
            <tr>
                <td>
                    <div style="font-size:13px;font-weight:500">{{ $clip->viral_title ?? $clip->title }}</div>
                    <div style="font-size:11px;color:#555">{{ number_format($clip->start_time, 1) }}s – {{ number_format($clip->end_time, 1) }}s</div>
                </td>
                <td>
                    <a href="{{ route('videos.show', $clip->video) }}" style="color:#7c3aed;font-size:12px">
                        {{ Str::limit($clip->video->title ?? $clip->video->youtube_id, 35) }}
                    </a>
                </td>
                <td style="color:#aaa;font-size:12px">{{ $clip->duration_formatted }}</td>
                <td>
                    @if($clip->virality_score)
                    <span class="virality {{ $clip->virality_score >= 7 ? 'v-high' : ($clip->virality_score >= 4 ? 'v-mid' : 'v-low') }}">
                        {{ number_format($clip->virality_score, 1) }}
                    </span>
                    @else – @endif
                </td>
                <td>
                    <span style="font-size:11px;color:#666">{{ $clip->clip_type ?? '–' }}</span>
                </td>
                <td><span class="badge b-{{ $clip->status }}">{{ $clip->status }}</span></td>
                <td style="text-align:right">
                    <a href="{{ route('clips.show', $clip) }}" class="btn btn-secondary btn-sm">View</a>
                    @if($clip->status === 'ready')
                    <a href="{{ route('clips.schedule', $clip) }}" class="btn btn-primary btn-sm">Schedule</a>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="7" class="empty-state">No clips yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div style="margin-top:16px">{{ $clips->links() }}</div>
@endsection
