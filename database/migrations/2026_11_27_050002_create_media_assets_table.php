<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table): void {
            $table->id();
            $table->string('original_name', 255);
            $table->string('stored_name', 255);
            $table->string('storage_disk', 30)->default('public');
            $table->string('storage_path', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes');
            $table->string('visibility', 20)->default('public');
            $table->string('alt_text', 255)->nullable();
            $table->string('caption', 255)->nullable();
            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['storage_disk', 'visibility']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_assets');
    }
};
