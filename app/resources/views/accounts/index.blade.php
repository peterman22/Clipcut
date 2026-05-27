@extends('layouts.clipcut')
@section('title', 'Social Accounts')

@section('content')
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
    <div class="page-title" style="margin:0">🔗 Social Accounts</div>
    <a href="{{ route('accounts.create') }}" class="btn btn-secondary">＋ Add Manually</a>
</div>

{{-- OAuth connect buttons --}}
<div class="card" style="margin-bottom:16px">
    <div style="font-weight:600;margin-bottom:14px;font-size:14px">Connect via OAuth</div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ route('oauth.youtube') }}" class="btn" style="background:#ff0000;color:#fff">
            ▶ Connect YouTube
        </a>
        <a href="{{ route('oauth.facebook') }}" class="btn" style="background:#1877f2;color:#fff">
            Connect Facebook / Instagram
        </a>
        <div class="btn btn-secondary" style="cursor:default;opacity:.5">
            TikTok (manual token)
        </div>
    </div>
    <div style="font-size:12px;color:#555;margin-top:10px">OAuth will redirect you to the platform to grant posting permissions.</div>
</div>

{{-- Connected accounts --}}
<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>Platform</th>
                <th>Account</th>
                <th>Token Expires</th>
                <th>Active</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse($accounts as $account)
            <tr>
                <td>
                    <span style="font-weight:600;text-transform:uppercase;font-size:12px">{{ $account->platform }}</span>
                </td>
                <td style="font-size:13px">{{ $account->account_name }}</td>
                <td style="font-size:12px;color:{{ $account->isTokenExpired() ? '#ef4444' : '#555' }}">
                    {{ $account->token_expires_at ? $account->token_expires_at->format('M d Y H:i') : 'Never' }}
                    {{ $account->isTokenExpired() ? '⚠ Expired' : '' }}
                </td>
                <td>
                    <form method="POST" action="{{ route('accounts.toggle', $account) }}">
                        @csrf
                        <button class="btn btn-sm {{ $account->is_active ? 'btn-success' : 'btn-secondary' }}">
                            {{ $account->is_active ? '✓ Active' : '○ Disabled' }}
                        </button>
                    </form>
                </td>
                <td style="text-align:right">
                    <form method="POST" action="{{ route('accounts.destroy', $account) }}"
                        onsubmit="return confirm('Remove this account?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm">Remove</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="empty-state">No accounts connected. Use OAuth above to connect.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
