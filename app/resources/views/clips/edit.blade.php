@extends('layouts.clipcut')
@section('title', 'Edit Clip Metadata')

@section('content')
<div style="max-width:700px">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px">
        <a href="{{ route('clips.show', $clip) }}" style="color:#555">← Back</a>
        <div class="page-title" style="margin:0">✏ Edit Metadata</div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('clips.update', $clip) }}">
            @csrf @method('PATCH')

            <div class="form-group">
                <label class="form-label">Viral Title</label>
                <input type="text" name="viral_title" class="form-input"
                    value="{{ old('viral_title', $clip->viral_title ?? $clip->title) }}" maxlength="100">
                <div class="form-hint">Keep it under 60 chars for YouTube Shorts</div>
            </div>

            <div class="form-group">
                <label class="form-label">Social Caption</label>
                <textarea name="social_caption" class="form-input" rows="5" maxlength="2200">{{ old('social_caption', $clip->social_caption) }}</textarea>
                <div class="form-hint">Shown on TikTok, Instagram, Facebook</div>
            </div>

            <div class="form-group">
                <label class="form-label">Hashtags</label>
                <input type="text" name="hashtags" class="form-input"
                    value="{{ old('hashtags', $clip->hashtags_string) }}"
                    placeholder="#viral #shorts #tiktok">
                <div class="form-hint">Space or comma-separated, # optional</div>
            </div>

            <div class="form-group">
                <label class="form-label">Short Description (YouTube SEO)</label>
                <input type="text" name="short_description" class="form-input"
                    value="{{ old('short_description', $clip->short_description) }}" maxlength="200">
            </div>

            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="{{ route('clips.show', $clip) }}" class="btn btn-secondary" style="margin-left:8px">Cancel</a>
        </form>
    </div>
</div>
@endsection
