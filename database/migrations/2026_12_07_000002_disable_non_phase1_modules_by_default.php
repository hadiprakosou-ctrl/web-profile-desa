<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const KEYS = [
        'module_development_enabled',
        'module_apbdes_enabled',
        'module_service_guide_enabled',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('site_settings')) {
            return;
        }

        $now = now();
        foreach (self::KEYS as $key) {
            DB::table('site_settings')->updateOrInsert(
                ['setting_key' => $key],
                [
                    'setting_value' => '0',
                    'value_type' => 'boolean',
                    'is_public' => true,
                    'updated_at' => $now,
                ]
            );
        }

        Cache::forget('site_settings.all');
    }

    public function down(): void
    {
        if (! Schema::hasTable('site_settings')) {
            return;
        }

        DB::table('site_settings')
            ->whereIn('setting_key', self::KEYS)
            ->update([
                'setting_value' => '1',
                'updated_at' => now(),
            ]);

        Cache::forget('site_settings.all');
    }
};
