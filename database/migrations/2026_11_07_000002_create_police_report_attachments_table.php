<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('police_report_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('police_report_id')->constrained()->cascadeOnDelete();
            $table->string('disk', 40)->default('local');
            $table->string('path');
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->timestamps();

            $table->index('police_report_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('police_report_attachments');
    }
};
