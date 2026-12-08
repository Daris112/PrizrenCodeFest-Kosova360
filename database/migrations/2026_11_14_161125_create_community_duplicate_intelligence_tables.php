<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_issue_groups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('municipality_id')->constrained()->cascadeOnDelete();
            $table->foreignId('community_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 180);
            $table->string('locality_text', 160)->nullable();
            $table->string('status', 24)->default('active')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['municipality_id', 'status', 'updated_at']);
        });

        Schema::create('community_issue_group_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->constrained('community_issue_groups')->cascadeOnDelete();
            $table->foreignId('police_report_id')->unique()->constrained('police_reports')->cascadeOnDelete();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['group_id', 'created_at']);
        });

        Schema::create('community_duplicate_matches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('municipality_id')->constrained()->cascadeOnDelete();
            $table->foreignId('report_id')->constrained('police_reports')->cascadeOnDelete();
            $table->foreignId('candidate_report_id')->constrained('police_reports')->cascadeOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('community_issue_groups')->nullOnDelete();
            $table->decimal('category_score', 5, 4)->default(0);
            $table->decimal('text_score', 5, 4)->default(0);
            $table->decimal('semantic_score', 5, 4)->nullable();
            $table->decimal('geographic_score', 5, 4)->nullable();
            $table->decimal('locality_score', 5, 4)->nullable();
            $table->decimal('temporal_score', 5, 4)->default(0);
            $table->decimal('details_score', 5, 4)->default(0);
            $table->decimal('overall_score', 5, 4)->default(0);
            $table->unsignedInteger('distance_meters')->nullable();
            $table->string('similarity_level', 12)->default('low')->index();
            $table->json('explanation')->nullable();
            $table->string('ai_status', 24)->default('not_requested');
            $table->string('review_status', 24)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_reason')->nullable();
            $table->timestamps();
            $table->unique(['report_id', 'candidate_report_id'], 'community_duplicate_pair_unique');
            $table->index(['municipality_id', 'review_status', 'created_at'], 'community_duplicate_muni_review_created_idx');
            $table->index(['municipality_id', 'similarity_level', 'review_status'], 'community_duplicate_muni_similarity_review_idx');
        });

        Schema::create('community_duplicate_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('municipality_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('community_issue_groups')->nullOnDelete();
            $table->foreignId('match_id')->nullable()->constrained('community_duplicate_matches')->nullOnDelete();
            $table->string('event_type', 40);
            $table->json('previous_state')->nullable();
            $table->json('new_state')->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['municipality_id', 'created_at']);
            $table->index(['group_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_duplicate_audits');
        Schema::dropIfExists('community_duplicate_matches');
        Schema::dropIfExists('community_issue_group_reports');
        Schema::dropIfExists('community_issue_groups');
    }
};
