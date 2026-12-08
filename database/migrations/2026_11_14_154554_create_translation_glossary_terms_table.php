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
        Schema::create('translation_glossary_terms', function (Blueprint $table) {
            $table->id();
            $table->string('source_locale', 5);
            $table->string('target_locale', 5);
            $table->string('source_term', 160);
            $table->string('translated_term', 160);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['source_locale', 'target_locale', 'source_term'], 'translation_glossary_direction_term_unique');
            $table->index(['source_locale', 'target_locale', 'is_active'], 'translation_glossary_locale_active_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translation_glossary_terms');
    }
};
