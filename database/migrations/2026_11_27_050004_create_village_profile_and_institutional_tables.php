<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_profile', function (Blueprint $table): void {
            $table->id();
            $table->string('village_name', 120);
            $table->string('official_name', 180);
            $table->string('subdistrict_name', 120);
            $table->string('regency_name', 120);
            $table->string('province_name', 120);
            $table->text('address')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('whatsapp', 40)->nullable();
            $table->json('operational_hours_json')->nullable();
            $table->json('social_links_json')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('area_km2', 12, 4)->nullable();
            $table->foreignId('logo_media_id')
                ->nullable()
                ->constrained('media_assets')
                ->restrictOnDelete();
            $table->foreignId('hero_media_id')
                ->nullable()
                ->constrained('media_assets')
                ->restrictOnDelete();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('organizational_positions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_position_id')
                ->nullable()
                ->constrained('organizational_positions')
                ->restrictOnDelete();
            $table->string('position_code', 40)->unique();
            $table->string('position_name', 150);
            $table->string('unit_name', 120)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
        });

        Schema::create('village_officials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('position_id')
                ->constrained('organizational_positions')
                ->restrictOnDelete();
            $table->string('name', 150);
            $table->text('bio')->nullable();
            $table->foreignId('photo_media_id')
                ->nullable()
                ->constrained('media_assets')
                ->restrictOnDelete();
            $table->date('term_start')->nullable();
            $table->date('term_end')->nullable();
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->string('status', 20)->default('draft');
            $table->unsignedBigInteger('import_batch_id')->nullable()->index();
            $table->timestamps();

            $table->index(['status', 'is_active', 'display_order']);
        });

        Schema::create('village_greetings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('village_official_id')
                ->nullable()
                ->constrained('village_officials')
                ->nullOnDelete();
            $table->string('speaker_name', 150);
            $table->string('speaker_title', 150);
            $table->string('term_label', 80)->nullable();
            $table->string('headline', 200);
            $table->string('excerpt', 500)->nullable();
            $table->longText('body');
            $table->foreignId('photo_media_id')
                ->nullable()
                ->constrained('media_assets')
                ->restrictOnDelete();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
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

            $table->index(['status', 'published_at']);
        });

        Schema::create('village_history', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->longText('content');
            $table->foreignId('cover_media_id')
                ->nullable()
                ->constrained('media_assets')
                ->restrictOnDelete();
            $table->string('source_note', 255)->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('history_milestones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('village_history_id')
                ->constrained('village_history')
                ->cascadeOnDelete();
            $table->string('year_label', 30);
            $table->string('event_title', 200);
            $table->text('description')->nullable();
            $table->foreignId('media_asset_id')
                ->nullable()
                ->constrained('media_assets')
                ->restrictOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('status', 20)->default('published');
            $table->timestamps();

            $table->index(['village_history_id', 'sort_order']);
        });

        Schema::create('village_visions', function (Blueprint $table): void {
            $table->id();
            $table->text('vision_text');
            $table->unsignedSmallInteger('period_start');
            $table->unsignedSmallInteger('period_end');
            $table->string('source_note', 255)->nullable();
            $table->boolean('is_current')->default(false);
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
            $table->timestamps();

            $table->index(['status', 'is_current']);
        });

        Schema::create('village_missions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vision_id')
                ->constrained('village_visions')
                ->cascadeOnDelete();
            $table->text('mission_text');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('status', 20)->default('published');
            $table->timestamps();

            $table->index(['vision_id', 'sort_order']);
        });

        Schema::create('village_boundaries', function (Blueprint $table): void {
            $table->id();
            $table->string('direction', 20)->unique();
            $table->string('neighbor_name', 150);
            $table->string('neighbor_subdistrict', 150)->nullable();
            $table->string('source_note', 255)->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('administrative_units', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('administrative_units')
                ->restrictOnDelete();
            $table->string('unit_type', 20);
            $table->string('unit_code', 30)->unique();
            $table->string('unit_name', 120);
            $table->string('head_name', 150)->nullable();
            $table->boolean('head_name_public')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('import_batch_id')->nullable()->index();
            $table->timestamps();

            $table->index(['unit_type', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('administrative_units');
        Schema::dropIfExists('village_boundaries');
        Schema::dropIfExists('village_missions');
        Schema::dropIfExists('village_visions');
        Schema::dropIfExists('history_milestones');
        Schema::dropIfExists('village_history');
        Schema::dropIfExists('village_greetings');
        Schema::dropIfExists('village_officials');
        Schema::dropIfExists('organizational_positions');
        Schema::dropIfExists('village_profile');
    }
};
