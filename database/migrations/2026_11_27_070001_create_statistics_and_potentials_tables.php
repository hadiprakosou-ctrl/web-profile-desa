<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demographic_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('period_year');
            $table->string('period_key', 30);
            $table->date('period_date');
            $table->unsignedBigInteger('population_total')->nullable();
            $table->unsignedBigInteger('male_total')->nullable();
            $table->unsignedBigInteger('female_total')->nullable();
            $table->unsignedBigInteger('household_total')->nullable();
            $table->unsignedBigInteger('source_document_id')->nullable()->index();
            $table->string('source_note', 255);
            $table->text('indicator_notes')->nullable();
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
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('import_batch_id')->nullable()->index();
            $table->timestamps();

            $table->unique(['period_year', 'period_key']);
            $table->index(['status', 'period_year']);
        });

        Schema::create('demographic_breakdowns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('snapshot_id')
                ->constrained('demographic_snapshots')
                ->cascadeOnDelete();
            $table->string('dimension', 40);
            $table->string('category_name', 120);
            $table->foreignId('administrative_unit_id')
                ->nullable()
                ->constrained('administrative_units')
                ->restrictOnDelete();
            $table->unsignedBigInteger('population_count');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unsignedBigInteger('import_batch_id')->nullable()->index();

            $table->unique(['snapshot_id', 'dimension', 'category_name'], 'demo_breakdowns_snapshot_dim_cat_unique');
        });

        Schema::create('potential_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('village_potentials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('potential_categories')
                ->restrictOnDelete();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->longText('description');
            $table->string('location', 200)->nullable();
            $table->foreignId('administrative_unit_id')
                ->nullable()
                ->constrained('administrative_units')
                ->restrictOnDelete();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->foreignId('cover_media_id')
                ->nullable()
                ->constrained('media_assets')
                ->restrictOnDelete();
            $table->string('source_note', 255)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('import_batch_id')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'category_id', 'is_featured']);
        });

        Schema::create('business_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('business_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('business_categories')
                ->restrictOnDelete();
            $table->string('business_code', 50)->nullable()->unique();
            $table->string('business_name', 180);
            $table->string('slug', 200)->unique();
            $table->text('description')->nullable();
            $table->string('owner_display_name', 120);
            $table->foreignId('administrative_unit_id')
                ->constrained('administrative_units')
                ->restrictOnDelete();
            $table->string('public_phone', 40)->nullable();
            $table->boolean('public_contact_consent')->default(false);
            $table->string('consent_note', 255)->nullable();
            $table->foreignId('cover_media_id')
                ->nullable()
                ->constrained('media_assets')
                ->restrictOnDelete();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('import_batch_id')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'is_active', 'category_id', 'administrative_unit_id', 'is_featured'], 'business_profiles_catalog_idx');
        });

        Schema::create('business_products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')
                ->constrained('business_profiles')
                ->cascadeOnDelete();
            $table->string('product_name', 180);
            $table->string('slug', 200)->unique();
            $table->text('description')->nullable();
            $table->string('packaging_info', 150)->nullable();
            $table->string('certification_note', 150)->nullable();
            $table->string('price_label', 80)->nullable();
            $table->date('price_updated_at')->nullable();
            $table->foreignId('media_asset_id')
                ->nullable()
                ->constrained('media_assets')
                ->restrictOnDelete();
            $table->boolean('is_featured')->default(false);
            $table->string('status', 20)->default('draft');
            $table->unsignedBigInteger('import_batch_id')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['business_id', 'status', 'is_featured']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_products');
        Schema::dropIfExists('business_profiles');
        Schema::dropIfExists('business_categories');
        Schema::dropIfExists('village_potentials');
        Schema::dropIfExists('potential_categories');
        Schema::dropIfExists('demographic_breakdowns');
        Schema::dropIfExists('demographic_snapshots');
    }
};
