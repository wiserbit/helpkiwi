<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('primary_url');
            $table->string('site_key')->unique();
            $table->json('allowed_domains')->nullable();
            $table->string('status')->default('active');
            $table->json('widget_settings')->nullable();
            $table->string('handoff_email')->nullable();
            $table->unsignedInteger('token_count')->default(0);
            $table->timestamp('last_crawled_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sites');
    }
};
