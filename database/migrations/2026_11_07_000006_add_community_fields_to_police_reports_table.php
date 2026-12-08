<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('police_reports', function (Blueprint $table): void {
            $table->string('report_type', 24)->default('police')->index();
            $table->foreignId('municipality_id')->nullable()->after('municipality')
                ->constrained('municipalities')->nullOnDelete();
            $table->foreignId('municipality_locality_id')->nullable()
                ->constrained('municipality_localities')->nullOnDelete();
            $table->foreignId('community_category_id')->nullable()
                ->constrained('community_categories')->nullOnDelete();
            $table->foreignId('municipal_department_id')->nullable()
                ->constrained('municipal_departments')->nullOnDelete();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('public_location_description', 255)->nullable();
            $table->string('public_title', 180)->nullable();
            $table->text('public_description')->nullable();
            $table->boolean('is_public')->default(false)->index();
            $table->foreignId('public_approved_by_user_id')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('public_approved_at')->nullable();
            $table->text('resolution_details')->nullable();
            $table->string('referred_institution', 160)->nullable();

            $table->index(['report_type', 'municipality_id', 'status']);
            $table->index(['report_type', 'is_public', 'created_at']);
        });

        Schema::table('police_report_updates', function (Blueprint $table): void {
            $table->string('action', 32)->default('status')->index();
            $table->foreignId('municipal_department_id')->nullable()
                ->constrained('municipal_departments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('police_report_updates', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('municipal_department_id');
            $table->dropIndex(['action']);
            $table->dropColumn('action');
        });

        Schema::table('police_reports', function (Blueprint $table): void {
            $table->dropIndex(['report_type', 'is_public', 'created_at']);
            $table->dropIndex(['report_type', 'municipality_id', 'status']);
            $table->dropConstrainedForeignId('public_approved_by_user_id');
            $table->dropConstrainedForeignId('municipal_department_id');
            $table->dropConstrainedForeignId('community_category_id');
            $table->dropConstrainedForeignId('municipality_locality_id');
            $table->dropConstrainedForeignId('municipality_id');
            $table->dropIndex(['report_type']);
            $table->dropColumn([
                'report_type',
                'latitude',
                'longitude',
                'public_location_description',
                'public_title',
                'public_description',
                'is_public',
                'public_approved_at',
                'resolution_details',
                'referred_institution',
            ]);
        });
    }
};
