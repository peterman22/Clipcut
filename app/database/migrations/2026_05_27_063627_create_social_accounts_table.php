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
        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->enum('platform', ['youtube', 'facebook', 'instagram', 'tiktok']);
            $table->string('account_name');
            $table->string('account_id')->nullable()->comment('platform user/page ID');
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->json('extra_data')->nullable()->comment('page_id, page_token, etc');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['platform', 'account_id']);
            $table->index('platform');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_accounts');
    }
};
