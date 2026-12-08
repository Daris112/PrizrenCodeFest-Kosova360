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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('preferred_locale', 16)->nullable()->change();
        });

        Schema::table('police_reports', function (Blueprint $table): void {
            $table->string('community_original_locale', 16)->nullable()->change();
        });

        Schema::table('content_translations', function (Blueprint $table): void {
            $table->string('source_locale', 16)->nullable()->change();
            $table->string('target_locale', 16)->change();
        });

        Schema::table('translation_glossary_terms', function (Blueprint $table): void {
            $table->string('source_locale', 16)->change();
            $table->string('target_locale', 16)->change();
        });

        foreach (['municipalities', 'community_categories'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (! Schema::hasColumn($tableName, 'name_rom')) {
                    $table->string('name_rom', 120)->nullable();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['municipalities', 'community_categories'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'name_rom')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropColumn('name_rom');
                });
            }
        }

    }
};
