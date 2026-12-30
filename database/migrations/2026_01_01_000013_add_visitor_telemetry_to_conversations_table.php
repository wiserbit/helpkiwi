<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->string('country_code', 2)->nullable()->index()->after('last_message_at');
            $table->string('device_type', 16)->nullable()->index()->after('country_code');
            $table->string('os_name', 40)->nullable()->after('device_type');
            $table->string('browser_name', 40)->nullable()->after('os_name');
            $table->string('language', 20)->nullable()->after('browser_name');
            $table->string('referrer_url', 500)->nullable()->after('language');
            $table->string('visitor_ip_hash', 64)->nullable()->after('referrer_url');
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex(['country_code']);
            $table->dropIndex(['device_type']);
            $table->dropColumn([
                'country_code',
                'device_type',
                'os_name',
                'browser_name',
                'language',
                'referrer_url',
                'visitor_ip_hash',
            ]);
        });
    }
};
