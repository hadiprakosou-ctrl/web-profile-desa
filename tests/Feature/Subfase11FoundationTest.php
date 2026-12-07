<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel;
use Mews\Purifier\Purifier;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Subfase11FoundationTest extends TestCase
{
    public function test_private_storage_disk_is_isolated_outside_public_root(): void
    {
        $privateConfig = config('filesystems.disks.private');

        $this->assertIsArray($privateConfig);
        $this->assertSame('private', $privateConfig['visibility']);
        $this->assertFalse($privateConfig['serve']);
        $this->assertSame(storage_path('app/private'), $privateConfig['root']);
        $this->assertNotEquals(
            Storage::disk('public')->path(''),
            Storage::disk('private')->path('')
        );
    }

    public function test_phase_1_import_guardrails_and_forbidden_headers_are_configured(): void
    {
        $this->assertSame(2048, config('desa.import.max_file_kb'));
        $this->assertSame(2000, config('desa.import.max_rows'));
        $this->assertSame(200, config('desa.import.chunk_size'));
        $this->assertSame(['xlsx', 'csv'], config('desa.import.allowed_extensions'));

        $forbidden = config('desa.import.forbidden_headers');
        $this->assertContains('nik', $forbidden);
        $this->assertContains('no_kk', $forbidden);
        $this->assertContains('tanggal_lahir', $forbidden);
    }

    public function test_forbidden_sid_tables_do_not_exist_in_phase_1_schema(): void
    {
        $forbiddenTables = [
            'residents',
            'citizens',
            'resident_documents',
            'service_types',
            'service_requests',
            'complaints',
            'social_assistance_programs',
            'social_assistance_recipients',
            'apbdes_budgets',
            'development_projects',
        ];

        foreach ($forbiddenTables as $table) {
            $this->assertFalse(
                Schema::hasTable($table),
                "Tabel terlarang Phase 1 [{$table}] tidak boleh ada pada skema."
            );
        }
    }

    public function test_core_phase_1_packages_are_registered(): void
    {
        $this->assertTrue(class_exists(Role::class));
        $this->assertTrue(class_exists(Purifier::class));
        $this->assertTrue(class_exists(Excel::class));
    }
}
