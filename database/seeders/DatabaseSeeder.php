<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
            SiteSettingSeeder::class,
            VillageProfileSeeder::class,
            NewsCategorySeeder::class,
            PotentialAndBusinessCategorySeeder::class,
            DocumentCategorySeeder::class,
            ImportTemplateSeeder::class,
            LetterMasterSeeder::class,
            AdminUserSeeder::class,
            DemoRoleAccountsSeeder::class,
        ]);
    }
}
