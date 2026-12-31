<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->unsignedTinyInteger('csat_rating')->nullable()->after('last_handoff_click_at');
            $table->string('csat_comment', 500)->nullable()->after('csat_rating');
            $table->timestamp('csat_rated_at')->nullable()->after('csat_comment');
            $table->index('csat_rated_at');
        });

        Schema::table('ai_settings', function (Blueprint $table) {
            $table->boolean('csat_enabled')->nullable()->after('public_widget_site_key');
        });
    }

    public function down(): void
    {
        Schema::table('ai_settings', function (Blueprint $table) {
            $table->dropColumn('csat_enabled');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex(['csat_rated_at']);
            $table->dropColumn(['csat_rating', 'csat_comment', 'csat_rated_at']);
        });
    }
};
