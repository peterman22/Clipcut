#!/usr/bin/env python3
"""
Clipcut Whisper Transcription Script
Usage: python3 transcribe.py --audio /path/to/audio.wav --model base --output /path/to/transcript.json
"""

import argparse
import json
import sys
import time


def transcribe(audio_path: str, model_name: str, output_path: str) -> None:
    try:
        import whisper
    except ImportError:
        print("ERROR: OpenAI Whisper not installed. Run: pip3 install openai-whisper", file=sys.stderr)
        sys.exit(1)

    print(f"[transcribe] Loading Whisper model: {model_name}", flush=True)
    start = time.time()
    model = whisper.load_model(model_name)

    print(f"[transcribe] Transcribing: {audio_path}", flush=True)
    result = model.transcribe(
        audio_path,
        word_timestamps=True,
        verbose=False,
    )

    elapsed = time.time() - start
    print(f"[transcribe] Done in {elapsed:.1f}s. Language: {result.get('language', '?')}", flush=True)

    # Build output structure
    output = {
        "text":     result.get("text", "").strip(),
        "language": result.get("language"),
        "segments": [],
        "words":    [],
    }

    for seg in result.get("segments", []):
        output["segments"].append({
            "id":    seg["id"],
            "start": seg["start"],
            "end":   seg["end"],
            "text":  seg["text"].strip(),
        })
        # Word-level timestamps
        for word in seg.get("words", []):
            output["words"].append({
                "word":  word["word"],
                "start": word["start"],
                "end":   word["end"],
            })

    with open(output_path, "w", encoding="utf-8") as f:
        json.dump(output, f, ensure_ascii=False, indent=2)

    print(f"[transcribe] Transcript saved: {output_path}", flush=True)
    print(f"[transcribe] Segments: {len(output['segments'])}, Words: {len(output['words'])}", flush=True)


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description="Whisper transcription for Clipcut")
    parser.add_argument("--audio",  required=True, help="Path to audio file (WAV)")
    parser.add_argument("--model",  default="base", help="Whisper model: tiny, base, small, medium, large")
    parser.add_argument("--output", required=True, help="Output JSON file path")
    args = parser.parse_args()

    transcribe(args.audio, args.model, args.output)
