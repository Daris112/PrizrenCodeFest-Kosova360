<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('police_report_updates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('police_report_id')->constrained()->cascadeOnDelete();
            $table->string('previous_status', 48)->nullable();
            $table->string('new_status', 48)->nullable();
            $table->text('description');
            $table->foreignId('staff_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_internal')->default(false)->index();
            $table->timestamps();

            $table->index(['police_report_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('police_report_updates');
    }
};
