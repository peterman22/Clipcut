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
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->string('youtube_url');
            $table->string('youtube_id', 20)->unique();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('channel_name')->nullable();
            $table->integer('duration')->nullable()->comment('seconds');
            $table->string('thumbnail_url')->nullable();
            $table->string('file_path')->nullable()->comment('local path to downloaded video');
            $table->string('audio_path')->nullable()->comment('local path to extracted audio');
            $table->bigInteger('file_size')->nullable()->comment('bytes');
            $table->enum('status', [
                'pending', 'downloading', 'downloaded',
                'transcribing', 'transcribed',
                'analyzing', 'analyzed',
                'clipping', 'completed', 'failed',
            ])->default('pending');
            $table->integer('clips_requested')->default(6);
            $table->integer('clip_min_duration')->default(30)->comment('seconds');
            $table->integer('clip_max_duration')->default(90)->comment('seconds');
            $table->json('metadata')->nullable()->comment('raw yt-dlp metadata');
            $table->text('error_message')->nullable();
            $table->timestamp('downloaded_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('youtube_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};
