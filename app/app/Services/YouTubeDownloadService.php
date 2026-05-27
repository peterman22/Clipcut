<?php

namespace App\Services;

use App\Models\Video;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class YouTubeDownloadService
{
    private string $ytdlp;
    private string $ffmpeg;
    private string $storageBase;

    public function __construct()
    {
        $this->ytdlp = config('clipcut.ytdlp_path', '/usr/local/bin/yt-dlp');
        $this->ffmpeg = config('clipcut.ffmpeg_path', '/usr/bin/ffmpeg');
        $this->storageBase = config('clipcut.videos_storage_path', storage_path('app/videos'));
    }

    public function extractYouTubeId(string $url): ?string
    {
        $patterns = [
            '/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/|youtube\.com\/shorts\/)([a-zA-Z0-9_-]{11})/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $m)) {
                return $m[1];
            }
        }
        return null;
    }

    public function fetchMetadata(string $url): array
    {
        $this->ensureYtdlpInstalled();

        $cmd = sprintf(
            '%s --dump-json --no-playlist %s 2>&1',
            escapeshellcmd($this->ytdlp),
            escapeshellarg($url)
        );

        exec($cmd, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new RuntimeException('yt-dlp metadata fetch failed: ' . implode("\n", $output));
        }

        $json = implode('', $output);
        $data = json_decode($json, true);

        if (! $data) {
            throw new RuntimeException('Failed to parse yt-dlp metadata JSON');
        }

        return [
            'title'        => $data['title'] ?? null,
            'description'  => $data['description'] ?? null,
            'channel_name' => $data['uploader'] ?? $data['channel'] ?? null,
            'duration'     => (int) ($data['duration'] ?? 0),
            'thumbnail_url'=> $data['thumbnail'] ?? null,
            'raw'          => $data,
        ];
    }

    public function download(Video $video): string
    {
        $this->ensureYtdlpInstalled();

        $dir = $this->storageBase . '/' . $video->youtube_id;

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $outputTemplate = $dir . '/video.%(ext)s';

        $cmd = sprintf(
            '%s -f "bestvideo[ext=mp4]+bestaudio[ext=m4a]/best[ext=mp4]/best" '
            . '--merge-output-format mp4 '
            . '--no-playlist '
            . '--progress '
            . '-o %s %s 2>&1',
            escapeshellcmd($this->ytdlp),
            escapeshellarg($outputTemplate),
            escapeshellarg($video->youtube_url)
        );

        $video->log("Starting download: {$video->youtube_url}", 'download');

        exec($cmd, $output, $exitCode);

        if ($exitCode !== 0) {
            $err = implode("\n", $output);
            throw new RuntimeException("yt-dlp download failed: $err");
        }

        // Find downloaded file
        $files = glob($dir . '/video.*');
        if (empty($files)) {
            throw new RuntimeException('Download completed but no file found in ' . $dir);
        }

        $filePath = $files[0];
        $fileSize = filesize($filePath);

        $video->log("Download complete: {$filePath} (" . number_format($fileSize / 1048576, 1) . ' MB)', 'download');

        return $filePath;
    }

    public function extractAudio(Video $video, string $videoPath): string
    {
        $dir = dirname($videoPath);
        $audioPath = $dir . '/audio.wav';

        $cmd = sprintf(
            '%s -y -i %s -vn -acodec pcm_s16le -ar 16000 -ac 1 %s 2>&1',
            escapeshellcmd($this->ffmpeg),
            escapeshellarg($videoPath),
            escapeshellarg($audioPath)
        );

        exec($cmd, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new RuntimeException('FFmpeg audio extraction failed: ' . implode("\n", $output));
        }

        $video->log("Audio extracted: {$audioPath}", 'download');

        return $audioPath;
    }

    private function ensureYtdlpInstalled(): void
    {
        if (! file_exists($this->ytdlp) && ! shell_exec('which yt-dlp')) {
            throw new RuntimeException(
                'yt-dlp not found. Install with: pip3 install yt-dlp  or  sudo curl -L https://github.com/yt-dlp/yt-dlp/releases/latest/download/yt-dlp -o /usr/local/bin/yt-dlp && sudo chmod +x /usr/local/bin/yt-dlp'
            );
        }
    }
}
