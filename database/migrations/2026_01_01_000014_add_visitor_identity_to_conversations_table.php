<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->string('visitor_name', 120)->nullable()->after('visitor_session_id');
            $table->string('visitor_email', 255)->nullable()->index()->after('visitor_name');
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex(['visitor_email']);
            $table->dropColumn([
                'visitor_name',
                'visitor_email',
            ]);
        });
    }
};
