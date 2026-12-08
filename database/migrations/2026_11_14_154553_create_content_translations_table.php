<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('content_translations', function (Blueprint $table) {
            $table->id();
            $table->string('content_type', 40);
            $table->unsignedBigInteger('content_id');
            $table->string('field', 40);
            $table->string('source_locale', 5)->nullable();
            $table->string('target_locale', 5);
            $table->char('source_hash', 64);
            $table->longText('generated_translation')->nullable();
            $table->longText('translated_text')->nullable();
            $table->string('status', 24)->default('pending');
            $table->string('provider', 24)->default('gemini');
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('error_code', 64)->nullable();
            $table->timestamps();
            $table->unique(['content_type', 'content_id', 'field', 'source_hash', 'target_locale'], 'content_translations_unique_source_target');
            $table->index(['content_type', 'content_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('content_translations');
    }
};
