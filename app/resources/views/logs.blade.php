@extends('layouts.clipcut')
@section('title', 'Processing Logs')

@section('content')
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
    <div class="page-title" style="margin:0">📋 Processing Logs</div>
</div>

<div class="card" style="margin-bottom:16px">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap">
        <select name="stage" class="form-select" style="width:auto">
            <option value="">All Stages</option>
            @foreach(['download','transcribe','analyze','render','metadata','posting'] as $stage)
            <option value="{{ $stage }}" {{ request('stage') === $stage ? 'selected' : '' }}>{{ ucfirst($stage) }}</option>
            @endforeach
        </select>
        <select name="level" class="form-select" style="width:auto">
            <option value="">All Levels</option>
            @foreach(['debug','info','warning','error'] as $level)
            <option value="{{ $level }}" {{ request('level') === $level ? 'selected' : '' }}>{{ ucfirst($level) }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">Filter</button>
        <a href="{{ route('logs') }}" class="btn btn-secondary">Reset</a>
    </form>
</div>

<div class="card">
    <div style="font-family:monospace;font-size:12px">
        @forelse($logs as $log)
        <div class="log-{{ $log->level }}" style="padding:4px 0;border-bottom:1px solid #181818;display:flex;gap:10px">
            <span style="color:#333;white-space:nowrap;min-width:75px">{{ $log->created_at->format('H:i:s') }}</span>
            <span style="min-width:55px;color:#444">[{{ strtoupper($log->stage) }}]</span>
            <span style="min-width:55px;
                {{ $log->level === 'error' ? 'color:#ef4444' : ($log->level === 'warning' ? 'color:#f59e0b' : 'color:#555') }}">
                {{ strtoupper($log->level) }}
            </span>
            <span style="flex:1">{{ $log->message }}</span>
        </div>
        @empty
        <div class="empty-state">No logs found.</div>
        @endforelse
    </div>
</div>
<div style="margin-top:16px">{{ $logs->links() }}</div>
@endsection
