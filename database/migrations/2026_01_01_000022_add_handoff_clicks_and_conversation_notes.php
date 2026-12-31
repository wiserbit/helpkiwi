<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->unsignedInteger('handoff_clicks_count')->default(0)->after('has_lead');
            $table->timestamp('last_handoff_click_at')->nullable()->after('handoff_clicks_count');
        });

        Schema::create('conversation_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['conversation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_notes');

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn(['handoff_clicks_count', 'last_handoff_click_at']);
        });
    }
};
