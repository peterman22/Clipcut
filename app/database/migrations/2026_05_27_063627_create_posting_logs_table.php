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
        Schema::create('posting_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('posting_schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('social_account_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['success', 'failed']);
            $table->string('platform_post_id')->nullable()->comment('ID returned by social platform');
            $table->string('platform_post_url')->nullable();
            $table->json('api_response')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();

            $table->index(['clip_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posting_logs');
    }
};
