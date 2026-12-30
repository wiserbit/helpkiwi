<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_settings', function (Blueprint $table) {
            $table->boolean('moderation_enabled')->nullable()->after('output_cost_per_1m');
            $table->string('moderation_model', 80)->nullable()->after('moderation_enabled');
        });

        Schema::table('sites', function (Blueprint $table) {
            $table->unsignedInteger('moderated_messages_count')->default(0)->after('token_count');
        });
    }

    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn('moderated_messages_count');
        });

        Schema::table('ai_settings', function (Blueprint $table) {
            $table->dropColumn(['moderation_enabled', 'moderation_model']);
        });
    }
};
