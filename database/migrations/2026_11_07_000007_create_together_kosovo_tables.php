<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volunteer_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('municipality_id')->nullable()->constrained()->nullOnDelete();
            $table->string('photo_path')->nullable();
            $table->text('biography')->nullable();
            $table->json('interests')->nullable();
            $table->boolean('is_public')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('volunteer_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organizer_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('municipality_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 180);
            $table->string('slug', 210)->unique();
            $table->text('description');
            $table->string('category', 48)->index();
            $table->string('location', 180);
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at');
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedSmallInteger('max_participants')->nullable();
            $table->text('required_skills')->nullable();
            $table->text('participation_requirements')->nullable();
            $table->text('safety_information');
            $table->unsignedTinyInteger('minimum_age')->nullable();
            $table->boolean('adult_supervision_required')->default(false);
            $table->dateTime('registration_deadline')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('status', 24)->default('draft')->index();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'starts_at', 'municipality_id'], 'volunteer_activities_listing_index');
        });

        Schema::create('volunteer_registrations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('volunteer_activity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('registered')->index();
            $table->dateTime('registered_at');
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();
            $table->unique(['volunteer_activity_id', 'user_id'], 'volunteer_registration_unique');
            $table->index(['volunteer_activity_id', 'status'], 'volunteer_registration_capacity_index');
        });

        Schema::create('activity_attendances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('volunteer_registration_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('attended')->default(false);
            $table->boolean('is_verified')->default(false)->index();
            $table->unsignedSmallInteger('verified_minutes')->nullable();
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('attendance_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('activity_attendance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->json('before_state')->nullable();
            $table->json('after_state');
            $table->string('action', 32);
            $table->timestamps();
            $table->index(['activity_attendance_id', 'created_at'], 'attendance_audits_history_index');
        });

        Schema::create('volunteer_achievements', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('name', 120);
            $table->string('description', 255);
            $table->string('icon', 48)->default('award');
            $table->unsignedSmallInteger('required_minutes')->nullable();
            $table->string('category', 48)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('user_achievements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('volunteer_achievement_id')->constrained()->cascadeOnDelete();
            $table->dateTime('awarded_at');
            $table->timestamps();
            $table->unique(['user_id', 'volunteer_achievement_id'], 'user_achievement_unique');
        });

        Schema::create('volunteer_certificates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('volunteer_activity_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('volunteer_achievement_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 40)->unique();
            $table->string('title', 180);
            $table->unsignedSmallInteger('verified_minutes')->nullable();
            $table->dateTime('issued_at');
            $table->timestamps();
            $table->unique(['user_id', 'volunteer_activity_id'], 'activity_certificate_unique');
            $table->unique(['user_id', 'volunteer_achievement_id'], 'achievement_certificate_unique');
        });

        Schema::create('community_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organizer_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('municipality_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 180);
            $table->string('slug', 210)->unique();
            $table->text('description');
            $table->string('cover_path')->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 24)->default('draft')->index();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'starts_on', 'municipality_id'], 'community_campaign_listing_index');
        });

        Schema::create('campaign_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('volunteer_activity_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['community_campaign_id', 'volunteer_activity_id'], 'campaign_activity_unique');
        });

        Schema::create('volunteer_activity_updates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('volunteer_activity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_user_id')->constrained('users')->restrictOnDelete();
            $table->text('message');
            $table->boolean('is_public')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('community_project_proposals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proposer_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('municipality_id')->constrained()->restrictOnDelete();
            $table->foreignId('municipality_locality_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 180);
            $table->string('slug', 210)->unique();
            $table->text('description');
            $table->string('category', 48)->index();
            $table->text('goals');
            $table->text('expected_benefits');
            $table->string('estimated_timeline', 120);
            $table->string('photo_path')->nullable();
            $table->string('status', 32)->default('submitted')->index();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['municipality_id', 'status', 'created_at'], 'project_proposal_municipality_index');
        });

        Schema::create('project_supporters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_project_proposal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['community_project_proposal_id', 'user_id'], 'project_support_unique');
        });

        Schema::create('project_status_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_project_proposal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->string('previous_status', 32)->nullable();
            $table->string('new_status', 32);
            $table->text('public_message')->nullable();
            $table->text('internal_note')->nullable();
            $table->timestamps();
            $table->index(['community_project_proposal_id', 'created_at'], 'project_status_history_index');
        });

        Schema::create('project_progress_updates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_project_proposal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_user_id')->constrained('users')->restrictOnDelete();
            $table->string('title', 160);
            $table->text('description');
            $table->string('photo_path')->nullable();
            $table->boolean('is_public')->default(false)->index();
            $table->timestamps();
            $table->index(['community_project_proposal_id', 'is_public', 'created_at'], 'project_progress_public_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_progress_updates');
        Schema::dropIfExists('project_status_history');
        Schema::dropIfExists('project_supporters');
        Schema::dropIfExists('community_project_proposals');
        Schema::dropIfExists('volunteer_activity_updates');
        Schema::dropIfExists('campaign_activities');
        Schema::dropIfExists('community_campaigns');
        Schema::dropIfExists('volunteer_certificates');
        Schema::dropIfExists('user_achievements');
        Schema::dropIfExists('volunteer_achievements');
        Schema::dropIfExists('attendance_audits');
        Schema::dropIfExists('activity_attendances');
        Schema::dropIfExists('volunteer_registrations');
        Schema::dropIfExists('volunteer_activities');
        Schema::dropIfExists('volunteer_profiles');
    }
};
