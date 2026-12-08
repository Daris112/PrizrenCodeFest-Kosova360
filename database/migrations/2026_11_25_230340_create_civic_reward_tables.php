<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('civic_reward_point_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('contribution_type', 64)->unique();
            $table->unsignedSmallInteger('points');
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('civic_reward_levels', function (Blueprint $table): void {
            $table->id();
            $table->string('level_key', 48)->unique();
            $table->string('name', 100);
            $table->unsignedInteger('minimum_points');
            $table->unsignedSmallInteger('sort_order')->unique();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('civic_reward_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('municipality_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('points');
            $table->string('contribution_type', 64)->index();
            $table->string('source_type', 64)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->text('reason');
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('idempotency_reference', 190)->unique();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at'], 'civic_reward_transactions_user_history');
            $table->index(['municipality_id', 'created_at'], 'civic_reward_transactions_municipality_history');
            $table->index(['source_type', 'source_id', 'contribution_type'], 'civic_reward_transactions_source');
        });

        Schema::create('civic_rewards', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 140);
            $table->text('description');
            $table->string('icon', 48)->default('gift');
            $table->unsignedInteger('points_required');
            $table->foreignId('municipality_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity_available')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->json('eligibility_conditions')->nullable();
            $table->text('redemption_instructions')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['municipality_id', 'is_active'], 'civic_rewards_availability');
        });

        Schema::create('civic_reward_redemptions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('reference')->unique();
            $table->uuid('request_key')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('municipality_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('civic_reward_id')->constrained('civic_rewards')->restrictOnDelete();
            $table->unsignedInteger('points_cost');
            $table->string('status', 24)->default('pending')->index();
            $table->timestamp('requested_at');
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_reason')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'requested_at'], 'civic_reward_redemptions_user_history');
            $table->index(['municipality_id', 'status', 'requested_at'], 'civic_reward_redemptions_review_queue');
        });

        $now = now();
        DB::table('civic_reward_point_rules')->insert([
            ['contribution_type' => 'community_report_verified', 'points' => 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['contribution_type' => 'community_issue_resolved', 'points' => 15, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['contribution_type' => 'volunteer_activity_attended', 'points' => 30, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['contribution_type' => 'community_project_completed', 'points' => 40, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['contribution_type' => 'environmental_campaign_participation', 'points' => 25, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['contribution_type' => 'community_activity_organized', 'points' => 50, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('civic_reward_levels')->insert([
            ['level_key' => 'community_starter', 'name' => 'Community Starter', 'minimum_points' => 0, 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['level_key' => 'active_citizen', 'name' => 'Active Citizen', 'minimum_points' => 100, 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['level_key' => 'community_champion', 'name' => 'Community Champion', 'minimum_points' => 300, 'sort_order' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['level_key' => 'kosovo_impact_leader', 'name' => 'Kosovo Impact Leader', 'minimum_points' => 600, 'sort_order' => 4, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('civic_reward_redemptions');
        Schema::dropIfExists('civic_rewards');
        Schema::dropIfExists('civic_reward_transactions');
        Schema::dropIfExists('civic_reward_levels');
        Schema::dropIfExists('civic_reward_point_rules');
    }
};
