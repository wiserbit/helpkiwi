<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->string('crawl_status', 30)->default('idle')->after('last_crawled_at');
            $table->json('crawl_progress')->nullable()->after('crawl_status');
        });

        Schema::table('knowledge_pages', function (Blueprint $table) {
            $table->string('source', 30)->default('crawl')->after('url');
        });
    }

    public function down(): void
    {
        Schema::table('knowledge_pages', function (Blueprint $table) {
            $table->dropColumn('source');
        });

        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn(['crawl_status', 'crawl_progress']);
        });
    }
};
