<?php

namespace App\Services;

use App\Models\Transcript;
use App\Models\Video;
use RuntimeException;

class TranscriptionService
{
    private string $pythonScriptsPath;
    private string $whisperModel;

    public function __construct()
    {
        $this->pythonScriptsPath = config('clipcut.python_scripts_path', base_path('../scripts'));
        $this->whisperModel = config('clipcut.whisper_model', 'base');
    }

    public function transcribe(Video $video): Transcript
    {
        $audioPath = $video->audio_path;

        if (! $audioPath || ! file_exists($audioPath)) {
            throw new RuntimeException("Audio file not found: {$audioPath}");
        }

        $scriptPath = $this->pythonScriptsPath . '/transcribe.py';

        if (! file_exists($scriptPath)) {
            throw new RuntimeException("Transcription script not found: {$scriptPath}. Run the setup commands.");
        }

        $outputPath = dirname($audioPath) . '/transcript.json';

        $cmd = sprintf(
            'python3 %s --audio %s --model %s --output %s 2>&1',
            escapeshellarg($scriptPath),
            escapeshellarg($audioPath),
            escapeshellarg($this->whisperModel),
            escapeshellarg($outputPath)
        );

        $video->log("Starting transcription with model: {$this->whisperModel}", 'transcribe');

        $startTime = microtime(true);
        exec($cmd, $output, $exitCode);
        $elapsed = microtime(true) - $startTime;

        if ($exitCode !== 0) {
            throw new RuntimeException('Transcription failed: ' . implode("\n", $output));
        }

        if (! file_exists($outputPath)) {
            throw new RuntimeException('Transcript output file not found after transcription');
        }

        $data = json_decode(file_get_contents($outputPath), true);

        if (! $data) {
            throw new RuntimeException('Failed to parse transcript JSON');
        }

        $transcript = Transcript::updateOrCreate(
            ['video_id' => $video->id],
            [
                'full_text'       => $data['text'] ?? '',
                'segments'        => $data['segments'] ?? [],
                'words'           => $data['words'] ?? null,
                'language'        => $data['language'] ?? null,
                'whisper_model'   => $this->whisperModel,
                'processing_time' => round($elapsed, 2),
            ]
        );

        $video->log(
            sprintf('Transcription complete in %.1fs. Language: %s. Segments: %d', $elapsed, $data['language'] ?? '?', count($data['segments'] ?? [])),
            'transcribe'
        );

        return $transcript;
    }
}
