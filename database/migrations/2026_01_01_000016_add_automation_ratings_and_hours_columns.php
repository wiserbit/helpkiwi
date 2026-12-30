<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table): void {
            $table->string('recrawl_schedule', 16)->default('manual')->after('context_strategy');
            $table->timestamp('next_recrawl_at')->nullable()->index()->after('recrawl_schedule');
            $table->json('business_hours')->nullable()->after('next_recrawl_at');
        });

        Schema::table('messages', function (Blueprint $table): void {
            $table->tinyInteger('rating')->nullable()->after('sources');
            $table->timestamp('rated_at')->nullable()->after('rating');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table): void {
            $table->dropColumn(['rating', 'rated_at']);
        });

        Schema::table('sites', function (Blueprint $table): void {
            $table->dropIndex(['next_recrawl_at']);
            $table->dropColumn(['recrawl_schedule', 'next_recrawl_at', 'business_hours']);
        });
    }
};
