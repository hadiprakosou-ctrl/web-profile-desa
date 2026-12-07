<?php

namespace App\Console\Commands;

use App\Models\AdminUser;
use Illuminate\Console\Command;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

class PortalSecurityCheckCommand extends Command
{
    protected $signature = 'portal:security-check {--strict : Gagalkan perintah bila ada peringatan keamanan atau kesiapan produksi}';

    protected $description = 'Audit konfigurasi keamanan, isolasi storage private, jadwal backup, dan kesiapan produksi portal desa.';

    public function handle(Schedule $schedule): int
    {
        $isProduction = config('app.env') === 'production';
        $appUrl = (string) config('app.url');
        $isHttpsUrl = str_starts_with($appUrl, 'https://');

        $checks = [];

        $hasAppKey = filled(config('app.key'));
        $checks[] = ['APP_KEY terkonfigurasi', $hasAppKey, $hasAppKey ? 'OK' : 'APP_KEY kosong'];

        $debugSafe = ! ($isProduction && config('app.debug'));
        $checks[] = [
            'APP_DEBUG aman untuk environment',
            $debugSafe,
            $debugSafe ? 'OK (env='.config('app.env').', debug='.(config('app.debug') ? 'true' : 'false').')' : 'BAHAYA: APP_DEBUG aktif di production',
        ];

        $sessionCookieSafe = ! ($isProduction && $isHttpsUrl && ! config('session.secure'));
        $checks[] = [
            'Cookie sesi HTTPS (SESSION_SECURE_COOKIE)',
            $sessionCookieSafe,
            $sessionCookieSafe ? 'OK' : 'Aktifkan SESSION_SECURE_COOKIE=true untuk HTTPS production',
        ];

        $privateNotExposed = ! is_link(public_path('private')) && ! File::exists(public_path('private'));
        $checks[] = [
            'Storage private terisolasi dari public/',
            $privateNotExposed,
            $privateNotExposed ? 'OK (public/private tidak terekspos)' : 'BAHAYA: public/private ditemukan',
        ];

        $storageWritable = File::isWritable(storage_path('app'));
        $checks[] = [
            'Direktori storage/app dapat ditulis',
            $storageWritable,
            $storageWritable ? 'OK' : 'storage/app tidak writable',
        ];

        $dbOk = false;
        $superAdminOk = false;
        try {
            DB::connection()->getPdo();
            $dbOk = true;
            $superAdminOk = AdminUser::query()
                ->where('is_active', true)
                ->role('Super Admin', 'admin')
                ->exists();
        } catch (Throwable) {
            $dbOk = false;
        }
        $checks[] = ['Koneksi database', $dbOk, $dbOk ? 'OK' : 'Gagal terhubung ke database'];
        $checks[] = ['Minimal 1 Super Admin aktif tersedia', $superAdminOk, $superAdminOk ? 'OK' : 'Belum ada Super Admin aktif'];

        $backupScheduled = collect($schedule->events())
            ->contains(fn ($event) => str_contains((string) $event->command, 'portal:backup'));
        $checks[] = [
            'Jadwal backup otomatis (portal:backup)',
            $backupScheduled,
            $backupScheduled ? 'OK (terjadwal harian 02:30 WIB)' : 'Jadwal portal:backup belum terdaftar',
        ];

        $this->table(['Pemeriksaan', 'Status', 'Keterangan'], array_map(
            fn (array $row) => [$row[0], $row[1] ? 'PASS' : 'FAIL', $row[2]],
            $checks
        ));

        $hasFailures = collect($checks)->contains(fn (array $row) => ! $row[1]);
        if ($hasFailures && ($this->option('strict') || $isProduction)) {
            $this->error('Audit keamanan menemukan konfigurasi yang wajib diperbaiki sebelum go-live.');

            return self::FAILURE;
        }

        $this->info('Audit keamanan selesai'.($hasFailures ? ' dengan catatan non-strict.' : ' (seluruh cek PASS).'));

        return self::SUCCESS;
    }
}
