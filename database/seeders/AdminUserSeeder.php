<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $username = (string) env('INITIAL_SUPERADMIN_USERNAME', 'superadmin');
        $email = (string) env('INITIAL_SUPERADMIN_EMAIL', 'superadmin@example.test');
        $password = (string) env('INITIAL_SUPERADMIN_PASSWORD', '');

        $existing = AdminUser::query()->where('username', $username)->first();
        if ($existing) {
            if (! $existing->hasRole('Super Admin', 'admin')) {
                $existing->assignRole('Super Admin');
            }

            return;
        }

        if ($password === '') {
            if (app()->environment('testing')) {
                $password = Str::password(24);
            } else {
                throw new RuntimeException('INITIAL_SUPERADMIN_PASSWORD wajib diatur di .env sebelum membuat akun Super Admin awal.');
            }
        }

        $admin = AdminUser::query()->create([
            'username' => $username,
            'name' => 'Super Administrator',
            'email' => $email,
            'password_hash' => Hash::make($password),
            'is_active' => true,
        ]);

        if (! $admin->hasRole('Super Admin', 'admin')) {
            $admin->assignRole('Super Admin');
        }
    }
}
