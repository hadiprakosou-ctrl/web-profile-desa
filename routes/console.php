<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('portal:backup --retention=14')
    ->dailyAt('02:30')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->description('Backup harian database serta storage public dan private portal desa');

Schedule::command('auth:clear-resets')
    ->dailyAt('03:00')
    ->timezone('Asia/Jakarta')
    ->description('Bersihkan token reset password admin yang kedaluwarsa');
