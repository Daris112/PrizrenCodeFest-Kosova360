<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('report_response_email_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('police_report_update_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('recipient_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('report_type', 24);
            $table->string('notification_type', 48)->default('report_response');
            $table->string('language', 2)->default('en');
            $table->string('status', 16)->default('queued')->index();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('last_error', 80)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_response_email_deliveries');
    }
};
