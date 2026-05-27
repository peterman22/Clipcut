<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Clipcut – @yield('title', 'Dashboard')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{background:#0f0f0f;color:#e5e5e5;font-family:system-ui,-apple-system,sans-serif}
        a{color:inherit;text-decoration:none}
        .sidebar{width:220px;background:#141414;border-right:1px solid #222;min-height:100vh;position:fixed;top:0;left:0;z-index:10;display:flex;flex-direction:column}
        .main{margin-left:220px;padding:28px;min-height:100vh}
        .nav-link{display:flex;align-items:center;gap:10px;padding:9px 14px;color:#888;border-radius:7px;margin:2px 8px;font-size:13.5px;transition:.15s}
        .nav-link:hover,.nav-link.active{background:#1e1e1e;color:#fff}
        .nav-cta{background:#1e0a4e!important;color:#b388ff!important;border:1px solid #3d1a8e!important;margin:10px 8px 4px!important}
        .nav-cta:hover{background:#2a0f6e!important}
        .card{background:#141414;border:1px solid #222;border-radius:10px;padding:20px}
        .card-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}
        .badge,.b{display:inline-block;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.3px}
        .b-pending{background:#1a1500;color:#d4a017}.b-processing,.b-downloading,.b-transcribing,.b-analyzing,.b-clipping{background:#001020;color:#29a3e0}
        .b-ready{background:#001f0d;color:#22c55e}.b-posted{background:#120030;color:#a855f7}
        .b-failed{background:#200000;color:#ef4444}.b-completed{background:#001f0d;color:#22c55e}
        .b-scheduled{background:#120030;color:#a855f7}.b-cancelled{background:#1a1a1a;color:#666}
        .btn{display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:6px;font-size:13px;font-weight:500;cursor:pointer;border:none;transition:.15s}
        .btn-primary{background:#7c3aed;color:#fff}.btn-primary:hover{background:#6d28d9}
        .btn-secondary{background:#1e1e1e;color:#ccc;border:1px solid #2a2a2a}.btn-secondary:hover{background:#252525}
        .btn-danger{background:#3d0000;color:#fca5a5;border:1px solid #7f1d1d}.btn-danger:hover{background:#7f1d1d}
        .btn-success{background:#052a14;color:#22c55e;border:1px solid #166534}.btn-success:hover{background:#166534}
        .btn-sm{padding:4px 10px;font-size:12px}
        .form-group{margin-bottom:16px}
        .form-label{display:block;font-size:13px;color:#888;margin-bottom:6px}
        .form-input{background:#0d0d0d;border:1px solid #2a2a2a;color:#e5e5e5;border-radius:6px;padding:9px 12px;width:100%;font-size:14px}
        .form-input:focus{outline:none;border-color:#7c3aed;box-shadow:0 0 0 2px #7c3aed22}
        .form-select{background:#0d0d0d;border:1px solid #2a2a2a;color:#e5e5e5;border-radius:6px;padding:9px 12px;width:100%;font-size:14px}
        .form-hint{font-size:12px;color:#555;margin-top:4px}
        .stat-card{background:#141414;border:1px solid #222;border-radius:10px;padding:18px 20px}
        .stat-val{font-size:30px;font-weight:700;color:#fff;line-height:1}
        .stat-lbl{font-size:12px;color:#555;margin-top:4px}
        .table{width:100%;border-collapse:collapse;font-size:13px}
        .table th{text-align:left;padding:8px 12px;border-bottom:1px solid #1e1e1e;color:#555;font-weight:500;font-size:11px;text-transform:uppercase}
        .table td{padding:10px 12px;border-bottom:1px solid #1a1a1a;vertical-align:middle}
        .table tr:hover td{background:#181818}
        .virality{display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:700}
        .v-high{background:#001f0d;color:#22c55e}.v-mid{background:#1a1000;color:#f59e0b}.v-low{background:#1f0000;color:#ef4444}
        .alert{padding:11px 16px;border-radius:8px;margin-bottom:16px;font-size:13.5px}
        .a-success{background:#001f0d;border:1px solid #166534;color:#22c55e}
        .a-error{background:#1f0000;border:1px solid #7f1d1d;color:#ef4444}
        .a-warn{background:#1a1000;border:1px solid #92400e;color:#f59e0b}
        .page-title{font-size:20px;font-weight:700;color:#fff;margin-bottom:20px}
        .grid-stats{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px;margin-bottom:24px}
        .section{margin-bottom:24px}
        .status-dot{width:8px;height:8px;border-radius:50%;display:inline-block;margin-right:6px}
        .dot-green{background:#22c55e}.dot-yellow{background:#f59e0b}.dot-red{background:#ef4444}.dot-blue{background:#29a3e0}
        .log-debug{color:#444}.log-info{color:#888}.log-warning{color:#f59e0b}.log-error{color:#ef4444}
        .thumbnail{width:80px;height:45px;object-fit:cover;border-radius:4px;background:#1a1a1a}
        .clip-thumb{width:48px;height:85px;object-fit:cover;border-radius:4px;background:#1a1a1a}
        code{background:#0d0d0d;border:1px solid #2a2a2a;border-radius:4px;padding:2px 6px;font-size:12px;font-family:monospace}
        .empty-state{text-align:center;padding:48px 20px;color:#555}
        .empty-state .icon{font-size:40px;margin-bottom:12px}
    </style>
</head>
<body>

<div class="sidebar">
    <div style="padding:20px 16px;border-bottom:1px solid #1e1e1e">
        <div style="font-size:20px;font-weight:800;color:#a855f7">✂ Clipcut</div>
        <div style="font-size:11px;color:#444;margin-top:3px">AI Content Engine</div>
    </div>

    <nav style="padding:10px 0;flex:1">
        <a href="{{ route('videos.create') }}" class="nav-link nav-cta">
            <span>＋</span> New Video
        </a>
        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <span>⚡</span> Dashboard
        </a>
        <a href="{{ route('videos.index') }}" class="nav-link {{ request()->routeIs('videos.*') ? 'active' : '' }}">
            <span>🎬</span> Videos
        </a>
        <a href="{{ route('clips.index') }}" class="nav-link {{ request()->routeIs('clips.*') ? 'active' : '' }}">
            <span>✂</span> Clips
        </a>
        <a href="{{ route('schedules.index') }}" class="nav-link {{ request()->routeIs('schedules.*') ? 'active' : '' }}">
            <span>📅</span> Schedules
        </a>
        <a href="{{ route('accounts.index') }}" class="nav-link {{ request()->routeIs('accounts.*') ? 'active' : '' }}">
            <span>🔗</span> Accounts
        </a>
        <a href="{{ route('logs') }}" class="nav-link {{ request()->routeIs('logs') ? 'active' : '' }}">
            <span>📋</span> Logs
        </a>
        <a href="/horizon" class="nav-link" target="_blank">
            <span>⚙</span> Queue Monitor
        </a>
    </nav>

    <div style="padding:12px 8px;border-top:1px solid #1e1e1e">
        <div style="padding:8px 14px;font-size:12px;color:#555">{{ auth()->user()->email }}</div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="nav-link" style="width:100%;background:none;cursor:pointer;border:none;text-align:left;color:#555">
                <span>↩</span> Logout
            </button>
        </form>
    </div>
</div>

<div class="main">
    @if(session('success'))
        <div class="alert a-success">✓ {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert a-error">✗ {{ session('error') }}</div>
    @endif
    @if(session('warning'))
        <div class="alert a-warn">⚠ {{ session('warning') }}</div>
    @endif
    @if($errors->any())
        <div class="alert a-error">
            @foreach($errors->all() as $e) ✗ {{ $e }}<br> @endforeach
        </div>
    @endif

    @yield('content')
</div>

<script>
// Auto-refresh processing videos every 10s
@if(isset($processingVideos) && $processingVideos->isNotEmpty())
setTimeout(() => location.reload(), 10000);
@endif
</script>

</body>
</html>
