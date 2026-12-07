<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_works', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('fiscal_year');
            $table->foreignId('budget_report_id')->nullable()->constrained('budget_reports')->nullOnDelete();
            $table->foreignId('administrative_unit_id')->nullable()->constrained('administrative_units')->nullOnDelete();
            $table->string('title', 180);
            $table->string('slug', 200)->unique();
            $table->string('sector', 100);
            $table->string('location_note', 200);
            $table->string('executor_name', 120);
            $table->string('funding_source', 120);
            $table->unsignedBigInteger('budget_amount')->default(0);
            $table->unsignedBigInteger('realized_amount')->default(0);
            $table->unsignedTinyInteger('physical_progress_pct')->default(0);
            $table->string('work_status', 24)->default('planned');
            $table->date('start_date')->nullable();
            $table->date('target_end_date')->nullable();
            $table->date('completed_date')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('before_media_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->foreignId('after_media_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->string('status', 24)->default('draft');
            $table->text('rejection_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'fiscal_year']);
            $table->index(['work_status', 'fiscal_year']);
        });

        Schema::create('village_work_updates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('village_work_id')->constrained('village_works')->cascadeOnDelete();
            $table->date('report_date');
            $table->unsignedTinyInteger('progress_pct');
            $table->unsignedBigInteger('spent_amount')->default(0);
            $table->string('summary', 255);
            $table->foreignId('photo_media_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamps();

            $table->index(['village_work_id', 'report_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_work_updates');
        Schema::dropIfExists('village_works');
    }
};
