<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('municipalities', function (Blueprint $table): void {
            $table->string('slug', 120)->nullable()->after('code');
            $table->text('description')->nullable()->after('name_en');
        });

        DB::table('municipalities')->orderBy('id')->each(function (object $municipality): void {
            $baseSlug = Str::slug($municipality->code) ?: 'municipality';
            $slug = $baseSlug;
            $suffix = 2;

            while (DB::table('municipalities')->where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$suffix++;
            }

            DB::table('municipalities')->where('id', $municipality->id)->update(['slug' => $slug]);
        });

        Schema::table('municipalities', function (Blueprint $table): void {
            $table->unique('slug', 'municipalities_slug_unique');
        });
    }

    public function down(): void
    {
        Schema::table('municipalities', function (Blueprint $table): void {
            $table->dropUnique('municipalities_slug_unique');
            $table->dropColumn(['slug', 'description']);
        });
    }
};
