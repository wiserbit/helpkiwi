<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_snippets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('question');
            $table->text('answer');
            $table->string('source')->default('manual');
            $table->boolean('enabled')->default(true);
            $table->unsignedInteger('token_count')->default(0);
            $table->timestamps();

            $table->index(['site_id', 'enabled']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_snippets');
    }
};
