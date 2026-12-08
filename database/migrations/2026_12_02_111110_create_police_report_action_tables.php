<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('police_report_actions')) {
            Schema::create('police_report_actions', function (Blueprint $table): void {
                $table->id();
                $table->string('reference', 40)->unique();
                $table->string('submission_key', 36)->unique();
                $table->string('ticket_key', 32)->nullable()->unique();
                $table->foreignId('police_report_id')->constrained('police_reports')->restrictOnDelete();
                $table->foreignId('municipality_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
                $table->string('type', 32);
                $table->string('status', 24);
                $table->string('report_category', 48);
                $table->string('report_subcategory', 48)->nullable();
                $table->date('incident_date')->nullable();
                $table->time('incident_time')->nullable();
                $table->text('incident_location')->nullable();
                $table->string('municipality', 120)->nullable();
                $table->string('vehicle_registration', 32)->nullable();
                $table->string('recipient_name', 160)->nullable();
                $table->text('recipient_address')->nullable();
                $table->decimal('fine_amount', 8, 2)->nullable();
                $table->text('rationale');
                $table->text('internal_note')->nullable();
                $table->timestamps();

                $table->index(['police_report_id', 'created_at'], 'police_report_action_report_created_idx');
                $table->index(['municipality_id', 'status', 'created_at'], 'police_report_action_municipality_status_idx');
            });
        }

        if (! Schema::hasTable('police_report_action_histories')) {
            Schema::create('police_report_action_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('police_report_action_id')->constrained('police_report_actions')->cascadeOnDelete();
                $table->string('previous_status', 24)->nullable();
                $table->string('new_status', 24);
                $table->foreignId('changed_by_user_id')->constrained('users')->restrictOnDelete();
                $table->text('explanation')->nullable();
                $table->dateTime('changed_at');

                $table->index(['police_report_action_id', 'changed_at'], 'police_report_action_history_changed_idx');
            });
        }

        if (! Schema::hasTable('police_report_action_attachments')) {
            Schema::create('police_report_action_attachments', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('police_report_action_id');
                $table->unsignedBigInteger('police_report_attachment_id');
                $table->foreign('police_report_action_id', 'pra_action_attachment_action_fk')
                    ->references('id')->on('police_report_actions')->cascadeOnDelete();
                $table->foreign('police_report_attachment_id', 'pra_action_attachment_report_file_fk')
                    ->references('id')->on('police_report_attachments')->restrictOnDelete();
                $table->unique(
                    ['police_report_action_id', 'police_report_attachment_id'],
                    'police_report_action_attachment_unique',
                );
            });
        }

        if (! Schema::hasForeignKey('police_report_action_attachments', ['police_report_action_id'])) {
            Schema::table('police_report_action_attachments', function (Blueprint $table): void {
                $table->foreign('police_report_action_id', 'pra_action_attachment_action_fk')
                    ->references('id')->on('police_report_actions')->cascadeOnDelete();
            });
        }

        if (! Schema::hasForeignKey('police_report_action_attachments', ['police_report_attachment_id'])) {
            Schema::table('police_report_action_attachments', function (Blueprint $table): void {
                $table->foreign('police_report_attachment_id', 'pra_action_attachment_report_file_fk')
                    ->references('id')->on('police_report_attachments')->restrictOnDelete();
            });
        }

        if (! Schema::hasIndex(
            'police_report_action_attachments',
            ['police_report_action_id', 'police_report_attachment_id'],
            'unique',
        )) {
            Schema::table('police_report_action_attachments', function (Blueprint $table): void {
                $table->unique(
                    ['police_report_action_id', 'police_report_attachment_id'],
                    'police_report_action_attachment_unique',
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('police_report_action_attachments');
        Schema::dropIfExists('police_report_action_histories');
        Schema::dropIfExists('police_report_actions');
    }
};
