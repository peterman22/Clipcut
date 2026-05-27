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
        Schema::create('processing_logs', function (Blueprint $table) {
            $table->id();
            $table->string('loggable_type');
            $table->unsignedBigInteger('loggable_id');
            $table->enum('level', ['debug', 'info', 'warning', 'error'])->default('info');
            $table->string('stage')->comment('download, transcribe, analyze, render, post');
            $table->text('message');
            $table->json('context')->nullable();
            $table->timestamps();

            $table->index(['loggable_type', 'loggable_id']);
            $table->index('stage');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processing_logs');
    }
};
