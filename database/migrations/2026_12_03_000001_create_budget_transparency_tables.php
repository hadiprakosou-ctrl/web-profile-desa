<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_reports', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('fiscal_year')->unique();
            $table->string('title', 180);
            $table->string('source_note', 255);
            $table->date('realization_cutoff_date')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->text('rejection_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('budget_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('budget_report_id')->constrained('budget_reports')->cascadeOnDelete();
            $table->string('section', 24)->index();
            $table->string('category_name', 150);
            $table->unsignedBigInteger('budget_amount')->default(0);
            $table->unsignedBigInteger('realized_amount')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['budget_report_id', 'section', 'category_name'], 'budget_entries_report_section_category_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_entries');
        Schema::dropIfExists('budget_reports');
    }
};
