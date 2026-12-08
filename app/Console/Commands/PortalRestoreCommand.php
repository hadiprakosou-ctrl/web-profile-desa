<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use PDO;
use Symfony\Component\Process\Process;
use ZipArchive;

class PortalRestoreCommand extends Command
{
    protected $signature = 'portal:restore
                            {archive : Path berkas backup .zip}
                            {--verify-only : Mode Restore Drill — validasi arsip, checksum SHA-256, dan integritas database di folder terisolasi tanpa menimpa data live}
                            {--force : Konfirmasi wajib untuk menimpa database dan berkas storage live}';

    protected $description = 'Memvalidasi (Restore Drill) atau memulihkan arsip backup Portal Desa dari file ZIP.';

    public function handle(): int
    {
        $archivePath = (string) $this->argument('archive');
        if (! is_file($archivePath)) {
            $this->error("Arsip backup tidak ditemukan: {$archivePath}");

            return self::FAILURE;
        }

        if (! class_exists(ZipArchive::class)) {
            $this->error('Ekstensi PHP ZipArchive tidak tersedia.');

            return self::FAILURE;
        }

        $verifyOnly = (bool) $this->option('verify-only');
        $force = (bool) $this->option('force');

        if (! $verifyOnly && ! $force) {
            $this->error('Demi keamanan data live, sertakan --verify-only untuk uji pemulihan atau --force untuk memulihkan sistem.');

            return self::FAILURE;
        }

        $zip = new ZipArchive;
        if ($zip->open($archivePath) !== true) {
            $this->error("Gagal membuka file arsip ZIP: {$archivePath}");

            return self::FAILURE;
        }

        $manifestRaw = $zip->getFromName('manifest.json');
        if ($manifestRaw === false) {
            $zip->close();
            $this->error('Berkas manifest.json tidak ditemukan di dalam arsip backup.');

            return self::FAILURE;
        }

        $manifest = json_decode($manifestRaw, true);
        if (! is_array($manifest) || empty($manifest['database_file']) || empty($manifest['database_sha256'])) {
            $zip->close();
            $this->error('Format manifest.json pada arsip backup tidak valid.');

            return self::FAILURE;
        }

        $manifestDbFile = str_replace('\\', '/', trim((string) $manifest['database_file']));
        if ($manifestDbFile === ''
            || str_contains($manifestDbFile, "\0")
            || str_starts_with($manifestDbFile, '/')
            || preg_match('/^[A-Za-z]:/', $manifestDbFile) === 1
            || preg_match('#(^|/)\.\.(/|$)#', $manifestDbFile) === 1) {
            $zip->close();
            $this->error('Path database pada manifest.json tidak valid.');

            return self::FAILURE;
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);
            if (! is_string($entryName) || $entryName === '' || str_contains($entryName, "\0")) {
                $zip->close();
                $this->error('Nama entri di dalam arsip backup tidak valid.');

                return self::FAILURE;
            }

            $normalizedEntry = str_replace('\\', '/', $entryName);
            if (str_starts_with($normalizedEntry, '/')
                || preg_match('/^[A-Za-z]:/', $normalizedEntry) === 1
                || preg_match('#(^|/)\.\.(/|$)#', $normalizedEntry) === 1) {
                $zip->close();
                $this->error("Terdeteksi path traversal berbahaya pada arsip backup: {$entryName}");

                return self::FAILURE;
            }

            $stat = $zip->statIndex($i);
            if (is_array($stat) && ($stat['opsys'] ?? null) === ZipArchive::OPSYS_UNIX) {
                $mode = ((int) ($stat['external_attributes'] ?? 0) >> 16) & 0xF000;
                if ($mode === 0xA000) {
                    $zip->close();
                    $this->error("Arsip backup mengandung symlink yang tidak diizinkan: {$entryName}");

                    return self::FAILURE;
                }
            }
        }

        $tempDir = storage_path('app/backups/restore-'.date('Ymd-His').'-'.substr(md5((string) microtime(true)), 0, 6));
        File::ensureDirectoryExists($tempDir);

        try {
            if (! $zip->extractTo($tempDir)) {
                $zip->close();
                $this->error('Gagal mengekstrak arsip backup.');

                return self::FAILURE;
            }
            $zip->close();

            $realTempDir = realpath($tempDir);
            $dbExtractedPath = $tempDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $manifestDbFile);
            $realDbPath = realpath($dbExtractedPath);

            if ($realTempDir === false
                || $realDbPath === false
                || ! is_file($realDbPath)
                || ! str_starts_with($realDbPath, $realTempDir.DIRECTORY_SEPARATOR)) {
                $this->error("File database tidak ditemukan pada hasil ekstraksi: {$manifest['database_file']}");

                return self::FAILURE;
            }

            $actualHash = hash_file('sha256', $realDbPath);
            if (! hash_equals((string) $manifest['database_sha256'], (string) $actualHash)) {
                $this->error('Checksum SHA-256 database tidak cocok! Arsip kemungkinan rusak atau telah dimodifikasi.');

                return self::FAILURE;
            }

            $driver = (string) ($manifest['db_driver'] ?? 'sqlite');
            if ($driver === 'sqlite' && filesize($realDbPath) > 0) {
                $pdo = new PDO('sqlite:'.$realDbPath);
                $check = $pdo->query('PRAGMA integrity_check')->fetchColumn();
                if ($check !== 'ok') {
                    $this->error("Pemeriksaan integritas SQLite gagal: {$check}");

                    return self::FAILURE;
                }
            }

            $extractedPublic = $tempDir.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'public';
            $extractedPrivate = $tempDir.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'private';
            $publicFiles = is_dir($extractedPublic) ? count(File::allFiles($extractedPublic)) : 0;
            $privateFiles = is_dir($extractedPrivate) ? count(File::allFiles($extractedPrivate)) : 0;

            if ($verifyOnly) {
                $this->info("RESTORE DRILL LULUS: {$archivePath}");
                $this->line('Tanggal Backup : '.($manifest['created_at'] ?? '-'));
                $this->line("Driver / DB    : {$driver} | Checksum SHA-256 terverifikasi");
                $this->line("Berkas Public  : {$publicFiles} | Berkas Private: {$privateFiles}");

                return self::SUCCESS;
            }

            $this->restoreLiveSystem($driver, $realDbPath, $extractedPublic, $extractedPrivate);
            $this->info('Pemulihan sistem selesai dilakukan. Disarankan menjalankan: php artisan optimize:clear');

            return self::SUCCESS;
        } finally {
            File::deleteDirectory($tempDir);
        }
    }

    private function restoreLiveSystem(string $driver, string $dbExtractedPath, string $extractedPublic, string $extractedPrivate): void
    {
        $connectionName = config('database.default');
        $connectionConfig = config("database.connections.{$connectionName}", []);

        if ($driver === 'sqlite') {
            $liveDb = (string) ($connectionConfig['database'] ?? database_path('database.sqlite'));
            if (is_file($liveDb)) {
                File::copy($liveDb, $liveDb.'.pre-restore.bak');
            }
            File::ensureDirectoryExists(dirname($liveDb));
            File::copy($dbExtractedPath, $liveDb);
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            $host = (string) ($connectionConfig['host'] ?? '127.0.0.1');
            $port = (string) ($connectionConfig['port'] ?? '3306');
            $database = (string) ($connectionConfig['database'] ?? '');
            $username = (string) ($connectionConfig['username'] ?? '');
            $password = (string) ($connectionConfig['password'] ?? '');

            $sql = file_get_contents($dbExtractedPath);
            if ($sql === false) {
                throw new \RuntimeException('Gagal membaca file SQL backup.');
            }

            $process = new Process([
                'mysql',
                '--host='.$host,
                '--port='.$port,
                '--user='.$username,
                $database,
            ], input: $sql, env: ['MYSQL_PWD' => $password]);
            $process->setTimeout(300);
            $process->run();

            if (! $process->isSuccessful()) {
                throw new \RuntimeException('mysql import gagal: '.trim($process->getErrorOutput()));
            }
        } else {
            throw new \RuntimeException("Driver database '{$driver}' tidak mendukung restore otomatis.");
        }

        if (is_dir($extractedPublic)) {
            File::copyDirectory($extractedPublic, storage_path('app/public'));
        }
        if (is_dir($extractedPrivate)) {
            File::copyDirectory($extractedPrivate, storage_path('app/private'));
        }
    }
}
