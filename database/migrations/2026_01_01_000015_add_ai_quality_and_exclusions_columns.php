<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table): void {
            $table->json('crawl_exclusions')->nullable()->after('crawl_progress');
            $table->string('context_strategy', 24)->default('auto')->after('crawl_exclusions');
        });

        Schema::table('messages', function (Blueprint $table): void {
            $table->json('sources')->nullable()->after('completion_tokens');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table): void {
            $table->dropColumn('sources');
        });

        Schema::table('sites', function (Blueprint $table): void {
            $table->dropColumn(['crawl_exclusions', 'context_strategy']);
        });
    }
};
