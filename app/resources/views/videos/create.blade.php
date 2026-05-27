@extends('layouts.clipcut')
@section('title', 'Add Video')

@section('content')
<div style="max-width:600px">
    <div class="page-title">🎬 Add New Video</div>

    <div class="card">
        <form method="POST" action="{{ route('videos.store') }}">
            @csrf

            <div class="form-group">
                <label class="form-label">YouTube URL *</label>
                <input type="url" name="youtube_url" class="form-input"
                    placeholder="https://www.youtube.com/watch?v=..."
                    value="{{ old('youtube_url') }}" required autofocus>
                <div class="form-hint">Paste any YouTube URL — regular videos, Shorts, or live recordings</div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px">
                <div class="form-group">
                    <label class="form-label">Clips to generate</label>
                    <input type="number" name="clips_requested" class="form-input"
                        value="{{ old('clips_requested', 6) }}" min="1" max="15" required>
                    <div class="form-hint">1 – 15</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Min clip length (s)</label>
                    <input type="number" name="clip_min_duration" class="form-input"
                        value="{{ old('clip_min_duration', 30) }}" min="10" max="300" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Max clip length (s)</label>
                    <input type="number" name="clip_max_duration" class="form-input"
                        value="{{ old('clip_max_duration', 90) }}" min="15" max="300" required>
                </div>
            </div>

            <div style="background:#0d0d0d;border:1px solid #1e1e1e;border-radius:8px;padding:14px;margin-bottom:20px">
                <div style="font-size:13px;font-weight:600;color:#888;margin-bottom:8px">⚡ Pipeline Steps</div>
                <div style="font-size:12px;color:#555;line-height:2">
                    1. Download video (yt-dlp)<br>
                    2. Extract audio (FFmpeg)<br>
                    3. Transcribe (OpenAI Whisper)<br>
                    4. AI analyzes for best moments (GPT-4o / Claude)<br>
                    5. Render vertical clips 9:16 (FFmpeg)<br>
                    6. Burn animated captions<br>
                    7. Generate viral titles + hashtags
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px">
                ⚡ Start Pipeline
            </button>
        </form>
    </div>
</div>
@endsection
