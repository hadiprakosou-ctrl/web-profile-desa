<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('citizen_report_logs');
        Schema::dropIfExists('citizen_reports');

        if (Schema::hasTable('site_settings')) {
            DB::table('site_settings')
                ->where('setting_key', 'module_aspirations_enabled')
                ->delete();
            Cache::forget('site_settings.all');
        }

        if (Schema::hasTable('permissions')) {
            DB::table('permissions')
                ->whereIn('name', ['aspirations.view', 'aspirations.manage'])
                ->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        if (Storage::disk('private')->exists('aspirations')) {
            Storage::disk('private')->deleteDirectory('aspirations');
        }
    }

    public function down(): void
    {
        // Modul pengaduan warga telah dihapus permanen dari ruang lingkup portal.
    }
};
