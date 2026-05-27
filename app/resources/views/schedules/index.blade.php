@extends('layouts.clipcut')
@section('title', 'Schedules')

@section('content')
<div class="page-title">📅 Post Schedules</div>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>Clip</th>
                <th>Platform</th>
                <th>Scheduled At</th>
                <th>Attempts</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse($schedules as $schedule)
            <tr>
                <td>
                    <a href="{{ route('clips.show', $schedule->clip) }}" style="color:#7c3aed;font-size:13px">
                        {{ Str::limit($schedule->clip->viral_title ?? $schedule->clip->title, 40) }}
                    </a>
                </td>
                <td style="font-size:12px">{{ ucfirst($schedule->socialAccount->platform) }} – {{ $schedule->socialAccount->account_name }}</td>
                <td style="font-size:12px;color:#888">{{ $schedule->scheduled_at->format('M d Y, H:i') }}</td>
                <td style="font-size:12px;color:#555">{{ $schedule->attempts }}/{{ $schedule->max_attempts }}</td>
                <td><span class="badge b-{{ $schedule->status }}">{{ $schedule->status }}</span></td>
                <td style="text-align:right;display:flex;gap:6px">
                    @if($schedule->status === 'pending')
                    <form method="POST" action="{{ route('schedules.dispatch', $schedule) }}">
                        @csrf
                        <button class="btn btn-success btn-sm">▶ Post Now</button>
                    </form>
                    <form method="POST" action="{{ route('schedules.destroy', $schedule) }}"
                        onsubmit="return confirm('Cancel this schedule?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm">Cancel</button>
                    </form>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="empty-state">No schedules yet. Schedule a clip to start posting.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div style="margin-top:16px">{{ $schedules->links() }}</div>
@endsection
