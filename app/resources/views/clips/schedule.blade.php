@extends('layouts.clipcut')
@section('title', 'Schedule Clip')

@section('content')
<div style="max-width:600px">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px">
        <a href="{{ route('clips.show', $clip) }}" style="color:#555">← Back</a>
        <div class="page-title" style="margin:0">📅 Schedule Post</div>
    </div>

    <div class="card" style="margin-bottom:16px">
        <div style="font-size:14px;font-weight:600">{{ $clip->viral_title ?? $clip->title }}</div>
        <div style="font-size:12px;color:#555;margin-top:4px">{{ $clip->duration_formatted }} · Score: {{ $clip->virality_score ? number_format($clip->virality_score, 1) : '–' }}</div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('clips.schedule.store', $clip) }}">
            @csrf

            <div class="form-group">
                <label class="form-label">Social Accounts *</label>
                @forelse($accounts as $account)
                <label style="display:flex;align-items:center;gap:10px;padding:10px;background:#0d0d0d;border:1px solid #1e1e1e;border-radius:6px;margin-bottom:6px;cursor:pointer">
                    <input type="checkbox" name="social_account_ids[]" value="{{ $account->id }}"
                        {{ in_array($account->id, old('social_account_ids', [])) ? 'checked' : '' }}>
                    <span style="font-size:14px">
                        {{ strtoupper($account->platform) }}
                    </span>
                    <span style="font-size:13px;color:#888">{{ $account->account_name }}</span>
                    @if(! $account->is_active)
                    <span class="badge" style="background:#1a1a1a;color:#555">Disabled</span>
                    @endif
                </label>
                @empty
                <div style="color:#ef4444;font-size:13px">
                    No social accounts connected.
                    <a href="{{ route('accounts.index') }}" style="color:#7c3aed">Connect one →</a>
                </div>
                @endforelse
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                <div class="form-group">
                    <label class="form-label">Post interval (hours)</label>
                    <input type="number" name="interval_hours" class="form-input"
                        value="{{ old('interval_hours', 7) }}" min="1" max="168">
                    <div class="form-hint">Hours between each platform post</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Start posting at *</label>
                    <input type="datetime-local" name="start_at" class="form-input"
                        value="{{ old('start_at', now()->addHour()->format('Y-m-d\TH:i')) }}" required>
                </div>
            </div>

            <div style="background:#0d0d0d;border:1px solid #1e1e1e;border-radius:8px;padding:14px;margin-bottom:20px;font-size:12px;color:#666">
                Each selected platform will be posted <strong style="color:#aaa">{{ old('interval_hours', 7) }} hours apart</strong>
                starting from your chosen time.
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px">
                📅 Create Schedule
            </button>
        </form>
    </div>
</div>
@endsection
