<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_settings', function (Blueprint $table) {
            $table->boolean('blocklist_enabled')->nullable()->after('markdown_responses');
            $table->text('blocklist_words')->nullable()->after('blocklist_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('ai_settings', function (Blueprint $table) {
            $table->dropColumn(['blocklist_enabled', 'blocklist_words']);
        });
    }
};
