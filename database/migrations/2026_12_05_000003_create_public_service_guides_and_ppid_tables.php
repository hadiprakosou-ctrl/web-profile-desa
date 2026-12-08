<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public_service_guides', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 180);
            $table->string('slug', 200)->unique();
            $table->string('category', 60);
            $table->string('summary', 500);
            $table->json('requirements_json');
            $table->json('steps_json');
            $table->string('estimated_duration', 100);
            $table->string('fee_note', 120);
            $table->string('service_hours', 150)->nullable();
            $table->foreignId('form_document_id')->nullable()->constrained('public_documents')->nullOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('status', 24)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'category', 'sort_order']);
        });

        Schema::create('ppid_information_items', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 180);
            $table->string('slug', 200)->unique();
            $table->string('classification', 40);
            $table->string('responsible_unit', 120);
            $table->text('summary');
            $table->foreignId('document_id')->nullable()->constrained('public_documents')->nullOnDelete();
            $table->string('external_url', 500)->nullable();
            $table->unsignedSmallInteger('published_year');
            $table->string('status', 24)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'classification', 'published_year'], 'ppid_items_status_class_year_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppid_information_items');
        Schema::dropIfExists('public_service_guides');
    }
};
