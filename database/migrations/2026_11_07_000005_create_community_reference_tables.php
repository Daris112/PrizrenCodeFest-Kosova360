<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('municipalities')) {
            Schema::create('municipalities', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('name_sq', 120);
                $table->string('name_sr', 120);
                $table->string('name_en', 120);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('municipality_localities')) {
            Schema::create('municipality_localities', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('municipality_id')->constrained()->cascadeOnDelete();
                $table->string('name', 160);
                $table->string('type', 24)->default('neighborhood');
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
                $table->unique(['municipality_id', 'name', 'type']);
            });
        }

        if (! Schema::hasTable('community_categories')) {
            Schema::create('community_categories', function (Blueprint $table): void {
                $table->id();
                $table->string('slug', 64)->unique();
                $table->string('name_sq', 120);
                $table->string('name_sr', 120);
                $table->string('name_en', 120);
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('municipal_departments')) {
            Schema::create('municipal_departments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('municipality_id')->constrained()->cascadeOnDelete();
                $table->string('name', 160);
                $table->string('description', 500)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
                $table->unique(['municipality_id', 'name']);
            });
        }

        if (! Schema::hasTable('community_routing_rules')) {
            Schema::create('community_routing_rules', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('municipality_id')->constrained()->cascadeOnDelete();
                $table->foreignId('community_category_id')->constrained()->cascadeOnDelete();
                $table->foreignId('municipal_department_id')->nullable()->constrained()->nullOnDelete();
                $table->string('external_institution', 160)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
                $table->unique(['municipality_id', 'community_category_id'], 'community_routing_unique');
            });
        }

        if (! Schema::hasTable('municipality_announcements')) {
            Schema::create('municipality_announcements', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('municipality_id')->constrained()->cascadeOnDelete();
                $table->foreignId('created_by_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title', 180);
                $table->text('description');
                $table->string('category', 48);
                $table->string('image_path')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->boolean('is_published')->default(false)->index();
                $table->timestamps();
                $table->index(['municipality_id', 'is_published', 'published_at'], 'municipality_announcements_public_index');
            });
        }

        if (! Schema::hasIndex('municipality_announcements', 'municipality_announcements_public_index')) {
            Schema::table('municipality_announcements', function (Blueprint $table): void {
                $table->index(['municipality_id', 'is_published', 'published_at'], 'municipality_announcements_public_index');
            });
        }

        if (! Schema::hasColumn('users', 'municipality_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->foreignId('municipality_id')->nullable()->after('role')
                    ->constrained('municipalities')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('municipality_id');
        });

        Schema::dropIfExists('municipality_announcements');
        Schema::dropIfExists('community_routing_rules');
        Schema::dropIfExists('municipal_departments');
        Schema::dropIfExists('community_categories');
        Schema::dropIfExists('municipality_localities');
        Schema::dropIfExists('municipalities');
    }
};
