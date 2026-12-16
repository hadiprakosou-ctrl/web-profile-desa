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
        Schema::create('village_complaints', function (Blueprint $table): void {
            $table->id();
            $table->string('ticket_code', 28)->unique();
            $table->string('category', 40);
            $table->string('priority', 20)->default('normal');
            $table->string('title', 180);
            $table->text('description');
            $table->string('location_note', 255)->nullable();
            $table->foreignId('administrative_unit_id')->nullable()->constrained('administrative_units')->nullOnDelete();
            $table->string('reporter_name', 120);
            $table->text('reporter_phone_encrypted');
            $table->string('reporter_phone_last4', 4);
            $table->string('reporter_phone_hash', 64);
            $table->string('reporter_email', 150)->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->boolean('privacy_consent')->default(true);
            $table->foreignId('attachment_media_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->foreignId('resolution_media_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->string('status', 28)->default('submitted');
            $table->boolean('is_public_summary')->default(false);
            $table->text('admin_response')->nullable();
            $table->text('internal_note')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at'], 'vc_status_created_idx');
            $table->index(['category', 'status'], 'vc_cat_status_idx');
            $table->index(['is_public_summary', 'status'], 'vc_public_status_idx');
            $table->index(['reporter_phone_hash'], 'vc_phone_hash_idx');
        });

        Schema::create('village_complaint_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('village_complaint_id')->constrained('village_complaints')->cascadeOnDelete();
            $table->string('from_status', 28)->nullable();
            $table->string('to_status', 28);
            $table->string('public_note', 500);
            $table->string('internal_note', 500)->nullable();
            $table->string('actor_type', 20)->default('admin');
            $table->foreignId('acted_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->string('actor_name', 120)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['village_complaint_id', 'created_at'], 'vcl_complaint_created_idx');
        });

        if (Schema::hasTable('site_settings')) {
            DB::table('site_settings')->updateOrInsert(
                ['setting_key' => 'module_complaints_enabled'],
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
                ->where('setting_key', 'module_complaints_enabled')
                ->delete();
            Cache::forget('site_settings.all');
        }

        Schema::dropIfExists('village_complaint_logs');
        Schema::dropIfExists('village_complaints');
    }
};
