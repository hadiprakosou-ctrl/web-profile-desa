<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('news_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('news_categories')
                ->restrictOnDelete();
            $table->foreignId('author_id')
                ->constrained('admin_users')
                ->restrictOnDelete();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->string('excerpt', 500)->nullable();
            $table->longText('body');
            $table->foreignId('thumbnail_media_id')
                ->nullable()
                ->constrained('media_assets')
                ->restrictOnDelete();
            $table->boolean('is_featured')->default(false);
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_note')->nullable();
            $table->string('meta_title', 160)->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at', 'is_featured']);
        });

        Schema::create('announcements', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->longText('content');
            $table->string('priority', 20)->default('info');
            $table->foreignId('attachment_media_id')
                ->nullable()
                ->constrained('media_assets')
                ->restrictOnDelete();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('status', 20)->default('draft');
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

            $table->index(['status', 'starts_at', 'ends_at', 'priority']);
        });

        Schema::create('events', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->longText('description');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->string('location', 200)->nullable();
            $table->string('organizer_name', 150)->nullable();
            $table->string('event_status', 20)->default('upcoming');
            $table->string('publish_status', 20)->default('draft');
            $table->foreignId('cover_media_id')
                ->nullable()
                ->constrained('media_assets')
                ->restrictOnDelete();
            $table->foreignId('related_news_id')
                ->nullable()
                ->constrained('news_posts')
                ->nullOnDelete();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['publish_status', 'event_status', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('news_posts');
        Schema::dropIfExists('news_categories');
    }
};
