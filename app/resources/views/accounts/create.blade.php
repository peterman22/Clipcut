@extends('layouts.clipcut')
@section('title', 'Add Account')

@section('content')
<div style="max-width:560px">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px">
        <a href="{{ route('accounts.index') }}" style="color:#555">← Back</a>
        <div class="page-title" style="margin:0">Add Account Manually</div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('accounts.store') }}">
            @csrf

            <div class="form-group">
                <label class="form-label">Platform *</label>
                <select name="platform" class="form-select" required>
                    <option value="">Select platform</option>
                    <option value="youtube" {{ old('platform') === 'youtube' ? 'selected' : '' }}>YouTube</option>
                    <option value="facebook" {{ old('platform') === 'facebook' ? 'selected' : '' }}>Facebook</option>
                    <option value="instagram" {{ old('platform') === 'instagram' ? 'selected' : '' }}>Instagram</option>
                    <option value="tiktok" {{ old('platform') === 'tiktok' ? 'selected' : '' }}>TikTok</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Account Name *</label>
                <input type="text" name="account_name" class="form-input"
                    value="{{ old('account_name') }}" placeholder="My Channel" required>
            </div>

            <div class="form-group">
                <label class="form-label">Account / Page ID</label>
                <input type="text" name="account_id" class="form-input"
                    value="{{ old('account_id') }}" placeholder="Optional platform ID">
            </div>

            <div class="form-group">
                <label class="form-label">Access Token *</label>
                <textarea name="access_token" class="form-input" rows="3" required
                    placeholder="Paste access token here">{{ old('access_token') }}</textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Refresh Token</label>
                <input type="text" name="refresh_token" class="form-input"
                    value="{{ old('refresh_token') }}" placeholder="Optional">
            </div>

            <div class="form-group">
                <label class="form-label">Extra Data (JSON)</label>
                <textarea name="extra_data" class="form-input" rows="2"
                    placeholder='{"page_id":"123","page_token":"..."}'>{{ old('extra_data') }}</textarea>
                <div class="form-hint">Optional. Used for Facebook page_id/page_token, etc.</div>
            </div>

            <button type="submit" class="btn btn-primary">Add Account</button>
        </form>
    </div>
</div>
@endsection
