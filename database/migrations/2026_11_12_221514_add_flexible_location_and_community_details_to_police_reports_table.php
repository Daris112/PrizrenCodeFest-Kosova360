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
        Schema::table('police_reports', function (Blueprint $table) {
            $table->string('community_subcategory', 80)->nullable()->after('community_category_id')->index();
            $table->string('locality_text', 160)->nullable()->after('municipality_locality_id')->index();
            $table->string('street_name', 160)->nullable()->after('locality_text');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('police_reports', function (Blueprint $table) {
            $table->dropIndex(['community_subcategory']);
            $table->dropIndex(['locality_text']);
            $table->dropColumn(['community_subcategory', 'locality_text', 'street_name']);
        });
    }
};
