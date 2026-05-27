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
        Schema::create('clips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->float('start_time')->comment('seconds from video start');
            $table->float('end_time')->comment('seconds from video start');
            $table->integer('duration')->nullable()->comment('computed: end_time - start_time');
            $table->string('file_path')->nullable()->comment('path to rendered clip file');
            $table->string('thumbnail_path')->nullable();
            $table->float('virality_score')->nullable()->comment('0-10 score from AI');
            $table->string('clip_type')->nullable()->comment('hook, emotional, educational, etc');
            $table->text('ai_reasoning')->nullable()->comment('why AI picked this moment');
            $table->string('caption_style')->default('tiktok')->comment('caption overlay style');

            // AI-generated metadata
            $table->text('social_caption')->nullable();
            $table->json('hashtags')->nullable();
            $table->string('viral_title')->nullable();
            $table->text('short_description')->nullable();

            $table->enum('status', [
                'pending', 'rendering', 'captioning', 'ready', 'scheduled', 'posted', 'failed',
            ])->default('pending');
            $table->text('error_message')->nullable();
            $table->timestamp('rendered_at')->nullable();
            $table->timestamps();

            $table->index(['video_id', 'status']);
            $table->index('virality_score');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clips');
    }
};
