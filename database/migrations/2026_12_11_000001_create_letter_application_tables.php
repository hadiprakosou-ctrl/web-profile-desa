<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique('lt_code_uq');
            $table->string('slug', 80)->unique('lt_slug_uq');
            $table->string('name', 150);
            $table->string('short_name', 80);
            $table->string('category', 60);
            $table->text('description')->nullable();
            $table->boolean('is_priority')->default(false);
            $table->boolean('requires_special_verification')->default(false);
            $table->boolean('supports_digital_signature')->default(false);
            $table->json('form_schema_json');
            $table->string('legal_notice', 500)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order'], 'lt_active_sort_idx');
        });

        Schema::create('letter_requirements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('letter_type_id')->constrained('letter_types')->cascadeOnDelete();
            $table->string('code', 60);
            $table->string('label', 160);
            $table->string('description', 500)->nullable();
            $table->boolean('is_required')->default(true);
            $table->string('accepted_mimes', 160)->default('application/pdf,image/jpeg,image/png');
            $table->unsignedInteger('max_size_kb')->default(5120);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['letter_type_id', 'code'], 'lr_type_code_uq');
            $table->index(['letter_type_id', 'sort_order'], 'lr_type_sort_idx');
        });

        Schema::create('letter_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('letter_type_id')->constrained('letter_types')->cascadeOnDelete();
            $table->string('code', 60)->unique('ltpl_code_uq');
            $table->string('name', 160);
            $table->string('numbering_format', 120);
            $table->string('subject_line', 200);
            $table->longText('body_html');
            $table->text('closing_note')->nullable();
            $table->string('signatory_title', 120)->default('Kepala Desa Satriamekar');
            $table->unsignedSmallInteger('version')->default(1);
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamps();

            $table->index(['letter_type_id', 'is_active'], 'ltpl_type_active_idx');
        });

        Schema::create('letter_applications', function (Blueprint $table): void {
            $table->id();
            $table->string('registration_number', 40)->unique('la_reg_no_uq');
            $table->string('verification_code', 64)->unique('la_verify_code_uq');
            $table->foreignId('letter_type_id')->constrained('letter_types')->restrictOnDelete();
            $table->string('applicant_name', 120);
            $table->text('nik_encrypted');
            $table->string('nik_hash', 64);
            $table->text('kk_encrypted');
            $table->string('kk_hash', 64);
            $table->string('birth_place', 80);
            $table->date('birth_date');
            $table->string('gender', 12);
            $table->string('address', 500);
            $table->string('whatsapp_number', 24);
            $table->string('email', 150)->nullable();
            $table->string('purpose', 500);
            $table->string('status', 32)->default('submitted');
            $table->string('delivery_mode', 32)->default('office_pickup');
            $table->string('official_letter_number', 120)->nullable()->unique('la_official_no_uq');
            $table->longText('rendered_letter_html')->nullable();
            $table->foreignId('signed_document_media_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->string('wa_notification_status', 24)->default('pending');
            $table->timestamp('wa_notified_at')->nullable();
            $table->text('applicant_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('retention_until')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'submitted_at'], 'la_status_submitted_idx');
            $table->index(['letter_type_id', 'status'], 'la_type_status_idx');
            $table->index('nik_hash', 'la_nik_hash_idx');
            $table->index('kk_hash', 'la_kk_hash_idx');
            $table->index('retention_until', 'la_retention_idx');
        });

        Schema::create('letter_application_data', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('letter_application_id')->constrained('letter_applications')->cascadeOnDelete();
            $table->string('field_key', 80);
            $table->string('field_label', 160);
            $table->string('field_type', 32)->default('text');
            $table->text('value_text')->nullable();
            $table->json('value_json')->nullable();
            $table->boolean('is_sensitive')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['letter_application_id', 'field_key'], 'lad_app_key_uq');
            $table->index(['letter_application_id', 'sort_order'], 'lad_app_sort_idx');
        });

        Schema::create('letter_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('letter_application_id')->constrained('letter_applications')->cascadeOnDelete();
            $table->foreignId('letter_requirement_id')->nullable()->constrained('letter_requirements')->nullOnDelete();
            $table->foreignId('media_asset_id')->constrained('media_assets')->restrictOnDelete();
            $table->string('document_label', 160);
            $table->string('verification_status', 24)->default('pending');
            $table->string('reviewer_note', 300)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['letter_application_id', 'verification_status'], 'ld_app_verif_idx');
            $table->index('media_asset_id', 'ld_media_idx');
        });

        Schema::create('letter_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('letter_application_id')->constrained('letter_applications')->cascadeOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->string('actor_type', 24)->default('system');
            $table->foreignId('actor_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->string('actor_name', 120);
            $table->text('note')->nullable();
            $table->text('wa_payload_summary')->nullable();
            $table->timestamp('created_at');

            $table->index(['letter_application_id', 'created_at'], 'lsh_app_created_idx');
        });

        if (Schema::hasTable('site_settings')) {
            DB::table('site_settings')->updateOrInsert(
                ['setting_key' => 'module_letter_submission_enabled'],
                [
                    'setting_value' => '1',
                    'value_type' => 'boolean',
                    'is_public' => true,
                    'updated_at' => now(),
                ]
            );
            Cache::forget('site_settings.all');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('site_settings')) {
            DB::table('site_settings')
                ->where('setting_key', 'module_letter_submission_enabled')
                ->delete();
            Cache::forget('site_settings.all');
        }

        Schema::dropIfExists('letter_status_histories');
        Schema::dropIfExists('letter_documents');
        Schema::dropIfExists('letter_application_data');
        Schema::dropIfExists('letter_applications');
        Schema::dropIfExists('letter_templates');
        Schema::dropIfExists('letter_requirements');
        Schema::dropIfExists('letter_types');
    }
};
