<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_settings', function (Blueprint $table) {
            $table->decimal('input_cost_per_1m', 8, 4)->nullable()->after('temperature');
            $table->decimal('output_cost_per_1m', 8, 4)->nullable()->after('input_cost_per_1m');
        });
    }

    public function down(): void
    {
        Schema::table('ai_settings', function (Blueprint $table) {
            $table->dropColumn(['input_cost_per_1m', 'output_cost_per_1m']);
        });
    }
};
