<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Component\Process\Process;
use ZipArchive;

class PortalBackupCommand extends Command
{
    protected $signature = 'portal:backup
                            {--output= : Path file arsip ZIP tujuan (opsional)}
                            {--retention=14 : Jumlah arsip backup harian terakhir yang dipertahankan di storage/app/backups}';

    protected $description = 'Membuat arsip backup lengkap (database + storage public & private) lengkap dengan manifest SHA-256.';

    public function handle(): int
    {
        if (! class_exists(ZipArchive::class)) {
            $this->error('Ekstensi PHP ZipArchive tidak tersedia pada server ini.');

            return self::FAILURE;
        }

        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);

        $timestamp = now('Asia/Jakarta')->format('Ymd-His');
        $customOutput = trim((string) $this->option('output'));
        $archivePath = $customOutput !== ''
            ? $customOutput
            : $backupDir.DIRECTORY_SEPARATOR."webdesa-backup-{$timestamp}.zip";

        File::ensureDirectoryExists(dirname($archivePath));

        $tempDir = $backupDir.DIRECTORY_SEPARATOR.'tmp-'.$timestamp.'-'.substr(md5((string) microtime(true)), 0, 6);
        File::ensureDirectoryExists($tempDir);

        try {
            $connectionName = config('database.default');
            $connectionConfig = config("database.connections.{$connectionName}", []);
            $driver = (string) ($connectionConfig['driver'] ?? 'sqlite');

            [$dbArchiveName, $dbTempPath] = $this->exportDatabase($driver, $connectionName, $connectionConfig, $tempDir);

            $dbSha256 = hash_file('sha256', $dbTempPath);
            if ($dbSha256 === false) {
                $this->error('Gagal menghitung checksum SHA-256 database backup.');

                return self::FAILURE;
            }

            $zip = new ZipArchive;
            if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                $this->error("Tidak dapat membuka arsip tujuan: {$archivePath}");

                return self::FAILURE;
            }

            $zip->addFile($dbTempPath, 'database/'.$dbArchiveName);

            $publicCount = $this->addDirectoryToZip($zip, storage_path('app/public'), 'storage/public');
            $privateCount = $this->addDirectoryToZip($zip, storage_path('app/private'), 'storage/private');

            $manifest = [
                'app_name' => config('app.name'),
                'app_env' => config('app.env'),
                'created_at' => now('Asia/Jakarta')->toIso8601String(),
                'db_connection' => $connectionName,
                'db_driver' => $driver,
                'database_file' => 'database/'.$dbArchiveName,
                'database_sha256' => $dbSha256,
                'public_files_count' => $publicCount,
                'private_files_count' => $privateCount,
            ];

            $zip->addFromString(
                'manifest.json',
                (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            );
            $zip->close();

            $retention = max(1, (int) $this->option('retention'));
            if ($customOutput === '') {
                $this->pruneOldBackups($backupDir, $retention);
            }

            $sizeKb = round((filesize($archivePath) ?: 0) / 1024, 1);
            $this->info("Backup berhasil dibuat: {$archivePath} ({$sizeKb} KiB)");
            $this->line("Database ({$driver}): {$dbArchiveName} | SHA-256: {$dbSha256}");
            $this->line("Berkas media public: {$publicCount} | Berkas private: {$privateCount}");

            return self::SUCCESS;
        } finally {
            File::deleteDirectory($tempDir);
        }
    }

    /**
     * @param  array<string, mixed>  $connectionConfig
     * @return array{0: string, 1: string}
     */
    private function exportDatabase(string $driver, string $connectionName, array $connectionConfig, string $tempDir): array
    {
        if ($driver === 'sqlite') {
            $sourcePath = (string) ($connectionConfig['database'] ?? database_path('database.sqlite'));
            $targetPath = $tempDir.DIRECTORY_SEPARATOR.'database.sqlite';

            if ($sourcePath === ':memory:') {
                try {
                    DB::connection($connectionName)->statement("VACUUM INTO '".str_replace("'", "''", $targetPath)."'");
                } catch (\Throwable) {
                    file_put_contents($targetPath, '');
                }

                return ['database.sqlite', $targetPath];
            }

            if (! is_file($sourcePath)) {
                throw new \RuntimeException("File database SQLite tidak ditemukan: {$sourcePath}");
            }

            // Gunakan VACUUM INTO agar snapshot konsisten tanpa kunci parsial, fallback ke copy jika gagal.
            try {
                DB::connection($connectionName)->statement("VACUUM INTO '".str_replace("'", "''", $targetPath)."'");
            } catch (\Throwable) {
                File::copy($sourcePath, $targetPath);
            }

            return ['database.sqlite', $targetPath];
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $targetPath = $tempDir.DIRECTORY_SEPARATOR.'database.sql';
            $host = (string) ($connectionConfig['host'] ?? '127.0.0.1');
            $port = (string) ($connectionConfig['port'] ?? '3306');
            $database = (string) ($connectionConfig['database'] ?? '');
            $username = (string) ($connectionConfig['username'] ?? '');
            $password = (string) ($connectionConfig['password'] ?? '');

            $process = new Process([
                'mysqldump',
                '--single-transaction',
                '--routines',
                '--triggers',
                '--host='.$host,
                '--port='.$port,
                '--user='.$username,
                $database,
            ], env: ['MYSQL_PWD' => $password]);
            $process->setTimeout(300);
            $process->run();

            if (! $process->isSuccessful()) {
                throw new \RuntimeException('mysqldump gagal: '.trim($process->getErrorOutput()));
            }

            file_put_contents($targetPath, $process->getOutput());

            return ['database.sql', $targetPath];
        }

        throw new \RuntimeException("Driver database '{$driver}' belum didukung oleh perintah backup otomatis.");
    }

    private function addDirectoryToZip(ZipArchive $zip, string $directory, string $zipPrefix): int
    {
        if (! is_dir($directory)) {
            return 0;
        }

        $count = 0;
        $realBase = realpath($directory) ?: $directory;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($realBase, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $filePath = $file->getRealPath();
            if ($filePath === false) {
                continue;
            }
            $relativePath = ltrim(str_replace('\\', '/', substr($filePath, strlen($realBase))), '/');
            if ($relativePath === '.gitignore') {
                continue;
            }

            $zip->addFile($filePath, $zipPrefix.'/'.$relativePath);
            $count++;
        }

        return $count;
    }

    private function pruneOldBackups(string $backupDir, int $retention): void
    {
        $archives = glob($backupDir.DIRECTORY_SEPARATOR.'webdesa-backup-*.zip') ?: [];
        rsort($archives);

        foreach (array_slice($archives, $retention) as $oldArchive) {
            @unlink($oldArchive);
        }
    }
}
