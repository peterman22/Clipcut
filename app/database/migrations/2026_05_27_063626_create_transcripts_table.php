<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transcripts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->longText('full_text')->nullable()->comment('plain text of full transcript');
            $table->json('segments')->nullable()->comment('Whisper segments with timestamps');
            $table->json('words')->nullable()->comment('word-level timestamps if available');
            $table->string('language', 10)->nullable();
            $table->string('whisper_model', 20)->nullable();
            $table->float('processing_time')->nullable()->comment('seconds taken to transcribe');
            $table->timestamps();

            $table->index('video_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transcripts');
    }
};
