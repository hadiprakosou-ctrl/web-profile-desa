<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_albums', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->text('description')->nullable();
            $table->string('category', 80)->nullable();
            $table->date('event_date')->nullable();
            $table->string('location', 200)->nullable();
            $table->foreignId('cover_media_id')
                ->nullable()
                ->constrained('media_assets')
                ->restrictOnDelete();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'event_date']);
        });

        Schema::create('gallery_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('album_id')
                ->constrained('gallery_albums')
                ->cascadeOnDelete();
            $table->foreignId('media_asset_id')
                ->constrained('media_assets')
                ->restrictOnDelete();
            $table->string('caption', 255)->nullable();
            $table->string('alt_text', 255);
            $table->string('photographer_credit', 120)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['album_id', 'sort_order']);
        });

        Schema::create('village_videos', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->text('description')->nullable();
            $table->string('provider', 30)->default('youtube');
            $table->string('external_url', 500);
            $table->string('embed_id', 100);
            $table->foreignId('thumbnail_media_id')
                ->nullable()
                ->constrained('media_assets')
                ->restrictOnDelete();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'is_featured', 'published_at']);
        });

        Schema::create('document_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
        });

        Schema::create('public_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('document_categories')
                ->restrictOnDelete();
            $table->foreignId('media_asset_id')
                ->constrained('media_assets')
                ->restrictOnDelete();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->string('document_number', 100)->nullable();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('document_year');
            $table->date('document_date')->nullable();
            $table->string('visibility', 20)->default('private');
            $table->boolean('is_featured')->default(false);
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('download_count')->default(0);
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_note')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['visibility', 'status', 'document_year', 'category_id', 'is_featured'], 'public_documents_catalog_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_documents');
        Schema::dropIfExists('document_categories');
        Schema::dropIfExists('village_videos');
        Schema::dropIfExists('gallery_items');
        Schema::dropIfExists('gallery_albums');
    }
};
