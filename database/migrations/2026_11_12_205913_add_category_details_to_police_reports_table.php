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
            $table->string('subcategory', 80)->nullable()->after('category')->index();
            $table->json('category_details')->nullable()->after('additional_context');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('police_reports', function (Blueprint $table): void {
            $table->dropIndex(['subcategory']);
            $table->dropColumn(['subcategory', 'category_details']);
        });
    }
};
