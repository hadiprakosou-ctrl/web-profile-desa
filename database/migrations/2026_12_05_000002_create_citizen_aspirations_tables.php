<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('citizen_reports', function (Blueprint $table): void {
            $table->id();
            $table->string('ticket_code', 24)->unique();
            $table->string('category', 40);
            $table->string('title', 180);
            $table->text('description');
            $table->string('location_note', 200)->nullable();
            $table->foreignId('administrative_unit_id')->nullable()->constrained('administrative_units')->nullOnDelete();
            $table->string('reporter_name', 120);
            $table->string('reporter_contact', 120)->nullable();
            $table->boolean('privacy_consent')->default(true);
            $table->foreignId('attachment_media_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->string('status', 24)->default('submitted');
            $table->boolean('is_public_summary')->default(false);
            $table->string('ip_hash', 64)->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['category', 'status']);
        });

        Schema::create('citizen_report_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('citizen_report_id')->constrained('citizen_reports')->cascadeOnDelete();
            $table->string('status_after', 24);
            $table->string('public_note', 500);
            $table->string('internal_note', 500)->nullable();
            $table->foreignId('acted_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamps();

            $table->index(['citizen_report_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('citizen_report_logs');
        Schema::dropIfExists('citizen_reports');
    }
};
