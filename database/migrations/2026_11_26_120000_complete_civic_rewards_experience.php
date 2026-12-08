<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('volunteer_activities', function (Blueprint $table): void {
            if (! Schema::hasColumn('volunteer_activities', 'volunteer_reward_enabled')) {
                $table->boolean('volunteer_reward_enabled')->default(false);
            }
            if (! Schema::hasColumn('volunteer_activities', 'volunteer_reward_points')) {
                $table->unsignedSmallInteger('volunteer_reward_points')->default(0);
            }
            if (! Schema::hasColumn('volunteer_activities', 'volunteer_reward_description')) {
                $table->string('volunteer_reward_description', 1000)->nullable();
            }
            if (! Schema::hasColumn('volunteer_activities', 'volunteer_reward_conditions')) {
                $table->string('volunteer_reward_conditions', 1000)->nullable();
            }
        });

        Schema::table('civic_reward_redemptions', function (Blueprint $table): void {
            if (! Schema::hasColumn('civic_reward_redemptions', 'fulfilled_at')) {
                $table->timestamp('fulfilled_at')->nullable();
            }
            if (! Schema::hasColumn('civic_reward_redemptions', 'fulfilled_by_user_id')) {
                $table->foreignId('fulfilled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('civic_rewards', function (Blueprint $table): void {
            if (! Schema::hasColumn('civic_rewards', 'image_path')) {
                $table->string('image_path')->nullable();
            }
        });

        $rewards = [
            ['Kosova360 Civic Impact Certificate', 'A digital certificate recognizing verified community contributions.', 100, 'file-text', true, ['fulfillment_type' => 'internal', 'text' => 'Issued digitally after administrator review.']],
            ['Volunteer Recognition Certificate', 'A digital certificate recognizing organizer-verified volunteer attendance.', 150, 'heart-handshake', true, ['fulfillment_type' => 'internal', 'text' => 'Issued digitally after administrator review.']],
            ['Community Champion Recognition', 'A digital recognition item for citizens who reach Community Champion status.', 300, 'sparkles', true, ['fulfillment_type' => 'internal', 'text' => 'Recognition is subject to administrator review.']],
            ['Educational Voucher', 'An example catalogue entry. This is inactive until a provider and terms are confirmed.', 250, 'file-text', false, ['fulfillment_type' => 'external', 'fulfillment_state' => 'awaiting_partner', 'text' => 'Awaiting provider confirmation; no voucher is currently offered.']],
            ['Cultural or Sports Event Ticket', 'An example catalogue entry. This is inactive until an event provider and ticket terms are confirmed.', 200, 'calendar', false, ['fulfillment_type' => 'external', 'fulfillment_state' => 'awaiting_partner', 'text' => 'Awaiting provider confirmation; no ticket is currently offered.']],
            ['Local Partner Discount', 'An example catalogue entry. This is inactive until a local partner and terms are confirmed.', 150, 'globe', false, ['fulfillment_type' => 'external', 'fulfillment_state' => 'awaiting_partner', 'text' => 'Awaiting partner confirmation; no discount is currently offered.']],
        ];

        foreach ($rewards as [$name, $description, $points, $icon, $active, $eligibility]) {
            $exists = DB::table('civic_rewards')->whereNull('municipality_id')->where('name', $name)->exists();
            if (! $exists) {
                DB::table('civic_rewards')->insert([
                    'name' => $name,
                    'description' => $description,
                    'icon' => $icon,
                    'points_required' => $points,
                    'municipality_id' => null,
                    'quantity_available' => null,
                    'is_active' => $active,
                    'eligibility_conditions' => json_encode($eligibility, JSON_THROW_ON_ERROR),
                    'redemption_instructions' => 'Requests are reviewed by the responsible administrator. Fulfilment follows the configured eligibility and availability.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Keep seeded catalogue records and activity reward data intact on rollback.
    }
};
