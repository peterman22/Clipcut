<?php

namespace App\Services;

use App\Models\Clip;
use App\Models\Video;
use RuntimeException;

class VideoRenderingService
{
    private string $ffmpeg;
    private string $clipsBase;

    public function __construct()
    {
        $this->ffmpeg   = config('clipcut.ffmpeg_path', '/usr/bin/ffmpeg');
        $this->clipsBase = config('clipcut.clips_storage_path', storage_path('app/clips'));
    }

    /**
     * Cut a raw clip (no captions) from source video to 9:16 vertical format.
     */
    public function renderClip(Video $video, Clip $clip): string
    {
        $outputDir = $this->clipsBase . '/' . $video->youtube_id;

        if (! is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $outputPath = $outputDir . '/clip_' . $clip->id . '_raw.mp4';

        // 9:16 vertical — 1080x1920
        // Center-crop: scale to fill height, crop width to 1080
        $duration = $clip->end_time - $clip->start_time;

        $cmd = sprintf(
            '%s -y '
            . '-ss %s '                  // seek to start (fast seek before -i)
            . '-i %s '                   // input
            . '-t %s '                   // duration
            . '-vf "scale=-2:1920,crop=1080:1920:(iw-1080)/2:(ih-1920)/2,setsar=1" '
            . '-c:v libx264 -preset fast -crf 23 '
            . '-c:a aac -b:a 128k '
            . '-movflags +faststart '
            . '%s 2>&1',
            escapeshellcmd($this->ffmpeg),
            escapeshellarg((string) $clip->start_time),
            escapeshellarg($video->file_path),
            escapeshellarg((string) $duration),
            escapeshellarg($outputPath)
        );

        $clip->log("Rendering raw clip: {$outputPath}", 'render');

        exec($cmd, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new RuntimeException('FFmpeg render failed: ' . implode("\n", $output));
        }

        return $outputPath;
    }

    /**
     * Generate thumbnail from clip at 1 second mark.
     */
    public function generateThumbnail(string $clipPath, string $outputPath): string
    {
        $cmd = sprintf(
            '%s -y -ss 1 -i %s -vframes 1 -q:v 2 %s 2>&1',
            escapeshellcmd($this->ffmpeg),
            escapeshellarg($clipPath),
            escapeshellarg($outputPath)
        );

        exec($cmd, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new RuntimeException('Thumbnail generation failed: ' . implode("\n", $output));
        }

        return $outputPath;
    }

    /**
     * Burn subtitles/captions into clip using an ASS subtitle file.
     */
    public function burnCaptions(string $rawClipPath, string $assPath, string $outputPath): string
    {
        // Use the subtitles filter with ASS styling
        $cmd = sprintf(
            '%s -y -i %s '
            . '-vf "ass=%s" '
            . '-c:v libx264 -preset fast -crf 22 '
            . '-c:a copy '
            . '-movflags +faststart '
            . '%s 2>&1',
            escapeshellcmd($this->ffmpeg),
            escapeshellarg($rawClipPath),
            escapeshellarg($assPath),
            escapeshellarg($outputPath)
        );

        exec($cmd, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new RuntimeException('Caption burning failed: ' . implode("\n", $output));
        }

        return $outputPath;
    }

    /**
     * Get video dimensions using ffprobe.
     */
    public function getVideoDimensions(string $videoPath): array
    {
        $ffprobe = str_replace('ffmpeg', 'ffprobe', $this->ffmpeg);

        $cmd = sprintf(
            '%s -v quiet -print_format json -show_streams -select_streams v:0 %s 2>&1',
            escapeshellcmd($ffprobe),
            escapeshellarg($videoPath)
        );

        exec($cmd, $output, $exitCode);

        $data = json_decode(implode('', $output), true);
        $stream = $data['streams'][0] ?? [];

        return [
            'width'  => (int) ($stream['width'] ?? 1080),
            'height' => (int) ($stream['height'] ?? 1920),
        ];
    }
}
