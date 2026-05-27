<?php

namespace App\Services;

use App\Models\Clip;
use App\Models\Transcript;
use App\Models\Video;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AiClipDetectionService
{
    private string $apiKey;
    private string $provider;

    public function __construct()
    {
        $this->provider = config('clipcut.ai_provider', 'openai');
        $this->apiKey = $this->provider === 'claude'
            ? config('clipcut.claude_api_key')
            : config('clipcut.openai_api_key');
    }

    public function detectClips(Video $video, Transcript $transcript): array
    {
        $timestampedText = $transcript->toTimestampedText();
        $duration = $video->duration;
        $clipsWanted = $video->clips_requested;
        $minDur = $video->clip_min_duration;
        $maxDur = $video->clip_max_duration;

        $prompt = $this->buildPrompt($timestampedText, $duration, $clipsWanted, $minDur, $maxDur);

        $video->log("Sending transcript to AI for clip detection ({$this->provider})", 'analyze');

        $rawResponse = $this->provider === 'claude'
            ? $this->callClaude($prompt)
            : $this->callOpenAI($prompt);

        $clips = $this->parseClipResponse($rawResponse);

        if (empty($clips)) {
            throw new RuntimeException('AI returned no clips. Raw response: ' . substr($rawResponse, 0, 500));
        }

        $video->log('AI detected ' . count($clips) . ' clips', 'analyze');

        return $clips;
    }

    private function buildPrompt(string $transcript, int $duration, int $count, int $minDur, int $maxDur): string
    {
        return <<<PROMPT
You are a viral content editor. Analyze the following video transcript and identify the {$count} most engaging, viral-worthy moments.

VIDEO DURATION: {$duration} seconds
CLIP DURATION RANGE: {$minDur}s - {$maxDur}s

TRANSCRIPT (format: [MM:SS.ss - MM:SS.ss] text):
{$transcript}

INSTRUCTIONS:
1. Find moments that would make great short-form vertical videos (TikTok/Reels/Shorts)
2. Prioritize in this order:
   - Strong hooks (attention-grabbing opening lines)
   - Emotional moments (stories, vulnerability, passion)
   - Controversial or surprising takes
   - Educational "aha" moments
   - Storytelling peaks
3. Each clip must be between {$minDur} and {$maxDur} seconds
4. Clips must NOT overlap
5. Start clips slightly before the key moment begins (natural entry point)

RESPOND ONLY with a valid JSON array. No preamble. No explanation. Example format:
[
  {
    "start_time": 12.5,
    "end_time": 67.0,
    "title": "The Hook That Changes Everything",
    "clip_type": "hook",
    "virality_score": 9.2,
    "ai_reasoning": "Opens with a bold counter-intuitive claim that hooks viewers immediately"
  }
]

clip_type must be one of: hook, emotional, controversial, educational, storytelling, highlight
virality_score is 0.0 - 10.0
PROMPT;
    }

    private function callOpenAI(string $prompt): string
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type'  => 'application/json',
        ])->timeout(120)->post('https://api.openai.com/v1/chat/completions', [
            'model'       => 'gpt-4o',
            'messages'    => [['role' => 'user', 'content' => $prompt]],
            'temperature' => 0.3,
            'max_tokens'  => 2000,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('OpenAI API error: ' . $response->body());
        }

        return $response->json('choices.0.message.content', '');
    }

    private function callClaude(string $prompt): string
    {
        $response = Http::withHeaders([
            'x-api-key'         => $this->apiKey,
            'anthropic-version' => '2023-06-01',
            'Content-Type'      => 'application/json',
        ])->timeout(120)->post('https://api.anthropic.com/v1/messages', [
            'model'      => 'claude-opus-4-7',
            'max_tokens' => 2000,
            'messages'   => [['role' => 'user', 'content' => $prompt]],
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Claude API error: ' . $response->body());
        }

        return $response->json('content.0.text', '');
    }

    private function parseClipResponse(string $rawResponse): array
    {
        // Extract JSON array from response (handle markdown code blocks)
        if (preg_match('/```(?:json)?\s*(\[[\s\S]*?\])\s*```/i', $rawResponse, $m)) {
            $json = $m[1];
        } elseif (preg_match('/(\[[\s\S]*\])/s', $rawResponse, $m)) {
            $json = $m[1];
        } else {
            throw new RuntimeException('No JSON array found in AI response');
        }

        $data = json_decode($json, true);

        if (! is_array($data)) {
            throw new RuntimeException('AI response JSON parse error: ' . json_last_error_msg());
        }

        return $data;
    }

    public function generateMetadata(Clip $clip, string $videoTitle): array
    {
        $prompt = <<<PROMPT
You are a viral social media expert. Generate metadata for this short-form video clip.

ORIGINAL VIDEO: {$videoTitle}
CLIP TITLE: {$clip->title}
CLIP TYPE: {$clip->clip_type}
CLIP DURATION: {$clip->duration} seconds
AI REASONING: {$clip->ai_reasoning}

Generate metadata in this EXACT JSON format (no preamble):
{
  "viral_title": "Compelling title under 60 chars",
  "social_caption": "Engaging caption 150-200 chars with emojis that drives engagement",
  "hashtags": ["hashtag1", "hashtag2", "hashtag3", "hashtag4", "hashtag5", "hashtag6", "hashtag7", "hashtag8"],
  "short_description": "SEO-friendly description under 100 chars"
}

Rules:
- viral_title should create curiosity or FOMO
- social_caption should have a hook, value, and CTA
- hashtags: mix of broad (1M+) and niche (100K) tags, no # prefix
- short_description for YouTube Shorts SEO
PROMPT;

        $rawResponse = $this->provider === 'claude'
            ? $this->callClaude($prompt)
            : $this->callOpenAI($prompt);

        // Extract JSON object
        if (preg_match('/```(?:json)?\s*(\{[\s\S]*?\})\s*```/i', $rawResponse, $m)) {
            $json = $m[1];
        } elseif (preg_match('/(\{[\s\S]*\})/s', $rawResponse, $m)) {
            $json = $m[1];
        } else {
            throw new RuntimeException('No JSON object in metadata response');
        }

        return json_decode($json, true) ?? [];
    }
}
