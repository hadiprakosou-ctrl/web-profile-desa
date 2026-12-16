<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            [
                'setting_key' => 'module_contact_form_enabled',
                'setting_value' => '0',
                'value_type' => 'boolean',
                'is_public' => true,
            ],
            [
                'setting_key' => 'module_map_enabled',
                'setting_value' => '1',
                'value_type' => 'boolean',
                'is_public' => true,
            ],
            [
                'setting_key' => 'module_search_enabled',
                'setting_value' => '1',
                'value_type' => 'boolean',
                'is_public' => true,
            ],
            [
                'setting_key' => 'module_development_enabled',
                'setting_value' => '0',
                'value_type' => 'boolean',
                'is_public' => true,
            ],
            [
                'setting_key' => 'module_apbdes_enabled',
                'setting_value' => '0',
                'value_type' => 'boolean',
                'is_public' => true,
            ],
            [
                'setting_key' => 'module_service_guide_enabled',
                'setting_value' => '0',
                'value_type' => 'boolean',
                'is_public' => true,
            ],
            [
                'setting_key' => 'module_letter_submission_enabled',
                'setting_value' => '1',
                'value_type' => 'boolean',
                'is_public' => true,
            ],
            [
                'setting_key' => 'module_complaints_enabled',
                'setting_value' => '1',
                'value_type' => 'boolean',
                'is_public' => true,
            ],
            [
                'setting_key' => 'footer_copyright_year',
                'setting_value' => '2026',
                'value_type' => 'string',
                'is_public' => true,
            ],
        ];

        foreach ($defaults as $item) {
            SiteSetting::query()->firstOrCreate(
                ['setting_key' => $item['setting_key']],
                $item
            );
        }
    }
}
