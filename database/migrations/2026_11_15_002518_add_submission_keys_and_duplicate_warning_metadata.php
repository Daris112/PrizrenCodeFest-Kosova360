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
            $table->uuid('submission_key')->nullable()->unique();
        });

        Schema::table('community_duplicate_matches', function (Blueprint $table): void {
            $table->foreignId('warning_report_id')->nullable()->constrained('police_reports')->nullOnDelete();
            $table->timestamp('citizen_warned_at')->nullable();
            $table->timestamp('citizen_proceeded_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('community_duplicate_matches', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('warning_report_id');
            $table->dropColumn(['citizen_warned_at', 'citizen_proceeded_at']);
        });

        Schema::table('police_reports', function (Blueprint $table): void {
            $table->dropUnique(['submission_key']);
            $table->dropColumn('submission_key');
        });
    }
};
