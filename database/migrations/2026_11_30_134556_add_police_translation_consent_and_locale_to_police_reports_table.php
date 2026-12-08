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
        Schema::table('police_reports', function (Blueprint $table): void {
            $table->string('police_original_locale', 16)->nullable();
            $table->timestamp('police_ai_translation_consent_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('police_reports', function (Blueprint $table): void {
            $table->dropColumn(['police_original_locale', 'police_ai_translation_consent_at']);
        });
    }
};
