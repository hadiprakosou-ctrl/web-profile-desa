<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('dataset_key', 60);
            $table->string('template_version', 20)->default('1.0');
            $table->json('schema_json');
            $table->json('mapping_preset_json')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('updated_at')->nullable();

            $table->unique(['dataset_key', 'template_version']);
        });

        Schema::create('import_batches', function (Blueprint $table): void {
            $table->id();
            $table->string('dataset_key', 60);
            $table->string('source_filename', 255);
            $table->string('source_storage_path', 255);
            $table->foreignId('uploaded_by')
                ->constrained('admin_users')
                ->restrictOnDelete();
            $table->foreignId('committed_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();
            $table->string('status', 30)->default('uploaded');
            $table->string('duplicate_policy', 20)->default('skip');
            $table->json('mapping_json')->nullable();
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('valid_rows')->default(0);
            $table->unsignedInteger('invalid_rows')->default(0);
            $table->unsignedInteger('inserted_rows')->default(0);
            $table->unsignedInteger('updated_rows')->default(0);
            $table->unsignedInteger('skipped_rows')->default(0);
            $table->timestamp('committed_at')->nullable();
            $table->timestamp('rolled_back_at')->nullable();
            $table->timestamps();

            $table->index(['dataset_key', 'status', 'created_at']);
        });

        Schema::create('import_staging_rows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')
                ->constrained('import_batches')
                ->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->json('raw_data_json');
            $table->json('normalized_data_json')->nullable();
            $table->json('validation_errors_json')->nullable();
            $table->string('row_action', 20)->default('error');
            $table->string('row_status', 20)->default('invalid');

            $table->unique(['batch_id', 'row_number']);
        });

        Schema::create('import_batch_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')
                ->constrained('import_batches')
                ->cascadeOnDelete();
            $table->string('entity_type', 100);
            $table->unsignedBigInteger('entity_id');
            $table->string('change_type', 20);
            $table->json('before_snapshot_json')->nullable();
            $table->timestamp('applied_at');

            $table->index(['batch_id', 'entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_batch_changes');
        Schema::dropIfExists('import_staging_rows');
        Schema::dropIfExists('import_batches');
        Schema::dropIfExists('import_templates');
    }
};
