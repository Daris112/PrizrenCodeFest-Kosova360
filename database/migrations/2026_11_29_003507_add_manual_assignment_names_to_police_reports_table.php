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
            $table->string('municipal_department_name', 160)->nullable()->after('municipal_department_id');
            $table->string('assigned_to_name', 160)->nullable()->after('assigned_to_user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('police_reports', function (Blueprint $table): void {
            $table->dropColumn(['municipal_department_name', 'assigned_to_name']);
        });
    }
};
