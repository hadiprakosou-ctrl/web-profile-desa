<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class BackupAndRestoreCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_backup_and_verify_only_restore_drill_commands_succeed(): void
    {
        $archivePath = storage_path('framework/testing/test-portal-backup.zip');
        @unlink($archivePath);

        try {
            $this->artisan('portal:backup', [
                '--output' => $archivePath,
            ])->assertExitCode(0);

            $this->assertFileExists($archivePath);

            $zip = new ZipArchive;
            $this->assertTrue($zip->open($archivePath) === true);

            $manifestRaw = $zip->getFromName('manifest.json');
            $this->assertNotFalse($manifestRaw);

            $manifest = json_decode((string) $manifestRaw, true);
            $this->assertIsArray($manifest);
            $this->assertArrayHasKey('database_file', $manifest);
            $this->assertArrayHasKey('database_sha256', $manifest);
            $this->assertNotFalse($zip->locateName((string) $manifest['database_file']));
            $zip->close();

            $this->artisan('portal:restore', [
                'archive' => $archivePath,
                '--verify-only' => true,
            ])->assertExitCode(0);
        } finally {
            @unlink($archivePath);
        }
    }
}
