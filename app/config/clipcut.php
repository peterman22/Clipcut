<?php

return [
    // ─── Paths ───────────────────────────────────────────────────────────────
    'videos_storage_path' => env('VIDEOS_STORAGE_PATH', storage_path('app/videos')),
    'clips_storage_path'  => env('CLIPS_STORAGE_PATH', storage_path('app/clips')),
    'python_scripts_path' => env('PYTHON_SCRIPTS_PATH', base_path('../scripts')),

    // ─── Binaries ────────────────────────────────────────────────────────────
    'ffmpeg_path'  => env('FFMPEG_PATH', '/usr/bin/ffmpeg'),
    'ffprobe_path' => env('FFPROBE_PATH', '/usr/bin/ffprobe'),
    'ytdlp_path'   => env('YTDLP_PATH', '/usr/local/bin/yt-dlp'),

    // ─── Whisper ─────────────────────────────────────────────────────────────
    'whisper_model' => env('WHISPER_MODEL', 'base'),

    // ─── AI ──────────────────────────────────────────────────────────────────
    'ai_provider'    => env('AI_PROVIDER', 'openai'), // 'openai' or 'claude'
    'openai_api_key' => env('OPENAI_API_KEY'),
    'claude_api_key' => env('CLAUDE_API_KEY'),

    // ─── Clip defaults ───────────────────────────────────────────────────────
    'max_clip_duration' => env('MAX_CLIP_DURATION', 90),
    'min_clip_duration' => env('MIN_CLIP_DURATION', 15),

    // ─── Social: YouTube ─────────────────────────────────────────────────────
    'youtube_client_id'     => env('YOUTUBE_CLIENT_ID'),
    'youtube_client_secret' => env('YOUTUBE_CLIENT_SECRET'),
    'youtube_redirect_uri'  => env('YOUTUBE_REDIRECT_URI'),

    // ─── Social: Facebook / Instagram ────────────────────────────────────────
    'facebook_app_id'      => env('FACEBOOK_APP_ID'),
    'facebook_app_secret'  => env('FACEBOOK_APP_SECRET'),
    'facebook_redirect_uri'=> env('FACEBOOK_REDIRECT_URI'),

    // ─── Social: TikTok ──────────────────────────────────────────────────────
    'tiktok_client_key'    => env('TIKTOK_CLIENT_KEY'),
    'tiktok_client_secret' => env('TIKTOK_CLIENT_SECRET'),
];
