<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('police_reports', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 24)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 48)->index();
            $table->string('title', 120);
            $table->text('description');
            $table->date('incident_date')->nullable();
            $table->time('incident_time')->nullable();
            $table->string('municipality', 100)->nullable()->index();
            $table->string('location_description', 255)->nullable();
            $table->text('additional_context')->nullable();
            $table->string('status', 48)->default('submitted')->index();
            $table->boolean('is_anonymous')->default(false)->index();
            $table->string('anonymous_tracking_hash')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['assigned_to_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('police_reports');
    }
};
