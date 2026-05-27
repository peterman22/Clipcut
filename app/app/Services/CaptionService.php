<?php

namespace App\Services;

use App\Models\Clip;
use App\Models\Transcript;
use RuntimeException;

class CaptionService
{
    /**
     * Generate an ASS (Advanced SubStation Alpha) caption file
     * with TikTok-style word-by-word highlighting.
     */
    public function generateAssFile(Clip $clip, Transcript $transcript, string $outputPath): string
    {
        $segments = $transcript->segments ?? [];

        // Filter segments within clip time window
        $clipStart = $clip->start_time;
        $clipEnd   = $clip->end_time;

        $relevantSegments = array_filter($segments, function ($seg) use ($clipStart, $clipEnd) {
            $segStart = $seg['start'] ?? 0;
            $segEnd   = $seg['end']   ?? 0;
            return $segEnd > $clipStart && $segStart < $clipEnd;
        });

        $assContent = $this->buildAssHeader();
        $assContent .= $this->buildAssEvents($relevantSegments, $clipStart, $clip->words ?? []);

        file_put_contents($outputPath, $assContent);

        return $outputPath;
    }

    private function buildAssHeader(): string
    {
        return <<<ASS
[Script Info]
ScriptType: v4.00+
PlayResX: 1080
PlayResY: 1920
ScaledBorderAndShadow: yes
YCbCr Matrix: TV.709

[V4+ Styles]
Format: Name, Fontname, Fontsize, PrimaryColour, SecondaryColour, OutlineColour, BackColour, Bold, Italic, Underline, StrikeOut, ScaleX, ScaleY, Spacing, Angle, BorderStyle, Outline, Shadow, Alignment, MarginL, MarginR, MarginV, Encoding
Style: Default,Arial Black,85,&H00FFFFFF,&H0000FFFF,&H00000000,&H80000000,-1,0,0,0,100,100,0,0,1,5,3,2,80,80,180,1
Style: Highlight,Arial Black,85,&H0000FFFF,&H0000FFFF,&H00000000,&H80000000,-1,0,0,0,100,100,0,0,1,5,3,2,80,80,180,1

[Events]
Format: Layer, Start, End, Style, Name, MarginL, MarginR, MarginV, Effect, Text
ASS;
    }

    private function buildAssEvents(array $segments, float $clipStart, array $words = []): string
    {
        $lines = "\n";

        // Use word-level timestamps if available
        if (! empty($words)) {
            return $lines . $this->buildWordLevelEvents($words, $clipStart);
        }

        // Fallback: use segment-level, show 1-5 words at a time
        foreach ($segments as $seg) {
            $text      = trim($seg['text'] ?? '');
            $segStart  = ($seg['start'] ?? 0) - $clipStart;
            $segEnd    = ($seg['end']   ?? 0) - $clipStart;

            if ($segStart < 0) {
                $segStart = 0;
            }
            if ($segEnd < 0) {
                continue;
            }

            // Split into chunks of max 5 words
            $wordChunks = array_chunk(explode(' ', $text), 5);
            $chunkCount = count($wordChunks);
            $segDuration = $segEnd - $segStart;
            $chunkDuration = $chunkCount > 0 ? $segDuration / $chunkCount : $segDuration;

            foreach ($wordChunks as $i => $chunk) {
                $chunkStart = $segStart + ($i * $chunkDuration);
                $chunkEnd   = $chunkStart + $chunkDuration;
                $chunkText  = strtoupper(implode(' ', $chunk));

                // Escape special ASS characters
                $chunkText = $this->escapeAss($chunkText);

                $lines .= sprintf(
                    "Dialogue: 0,%s,%s,Default,,0,0,0,,%s\n",
                    $this->formatAssTime($chunkStart),
                    $this->formatAssTime($chunkEnd),
                    $chunkText
                );
            }
        }

        return $lines;
    }

    private function buildWordLevelEvents(array $words, float $clipStart): string
    {
        $lines = '';
        $buffer = [];
        $bufferStart = null;
        $bufferEnd = null;
        $maxWordsPerLine = 4;

        foreach ($words as $word) {
            $wordStart = ($word['start'] ?? 0) - $clipStart;
            $wordEnd   = ($word['end']   ?? 0) - $clipStart;

            if ($wordEnd < 0) {
                continue;
            }
            if ($wordStart < 0) {
                $wordStart = 0;
            }

            if ($bufferStart === null) {
                $bufferStart = $wordStart;
            }

            $buffer[] = $word['word'] ?? '';
            $bufferEnd = $wordEnd;

            if (count($buffer) >= $maxWordsPerLine) {
                $text = strtoupper(implode(' ', $buffer));
                $lines .= sprintf(
                    "Dialogue: 0,%s,%s,Default,,0,0,0,,%s\n",
                    $this->formatAssTime($bufferStart),
                    $this->formatAssTime($bufferEnd),
                    $this->escapeAss($text)
                );
                $buffer = [];
                $bufferStart = null;
            }
        }

        // Flush remaining buffer
        if (! empty($buffer) && $bufferStart !== null) {
            $text = strtoupper(implode(' ', $buffer));
            $lines .= sprintf(
                "Dialogue: 0,%s,%s,Default,,0,0,0,,%s\n",
                $this->formatAssTime($bufferStart),
                $this->formatAssTime($bufferEnd),
                $this->escapeAss($text)
            );
        }

        return $lines;
    }

    private function formatAssTime(float $seconds): string
    {
        $h  = intdiv((int) $seconds, 3600);
        $m  = intdiv((int) $seconds % 3600, 60);
        $s  = (int) $seconds % 60;
        $cs = round(($seconds - floor($seconds)) * 100); // centiseconds

        return sprintf('%d:%02d:%02d.%02d', $h, $m, $s, $cs);
    }

    private function escapeAss(string $text): string
    {
        return str_replace(['{', '}', '\\'], ['\\{', '\\}', '\\\\'], $text);
    }
}
