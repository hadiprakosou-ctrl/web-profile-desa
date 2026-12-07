<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DemoRoleAccountsSeeder extends Seeder
{
    /**
     * Membuat akun demo lokal untuk role non-Super-Admin menggunakan password dari .env.
     * Hanya dijalankan pada environment local dan dilewati jika password env belum diisi.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $accounts = [
            [
                'role' => 'Admin Desa',
                'name' => 'Demo Admin Desa',
                'username' => 'admin_desa_demo',
                'email' => 'admin-desa@example.test',
                'password_env' => 'DEMO_ADMIN_DESA_PASSWORD',
            ],
            [
                'role' => 'Editor',
                'name' => 'Demo Editor',
                'username' => 'editor_demo',
                'email' => 'editor@example.test',
                'password_env' => 'DEMO_EDITOR_PASSWORD',
            ],
            [
                'role' => 'Operator Data',
                'name' => 'Demo Operator Data',
                'username' => 'operator_data_demo',
                'email' => 'operator-data@example.test',
                'password_env' => 'DEMO_OPERATOR_DATA_PASSWORD',
            ],
        ];

        foreach ($accounts as $account) {
            $role = Role::query()
                ->where('guard_name', 'admin')
                ->where('name', $account['role'])
                ->firstOrFail();

            $existing = AdminUser::query()->where('username', $account['username'])->first();
            if ($existing) {
                $existing->syncRoles([$role]);

                continue;
            }

            $password = (string) env($account['password_env'], '');
            if ($password === '') {
                $this->command?->warn("Lewati pembuatan akun {$account['username']}: atur {$account['password_env']} di .env lokal terlebih dahulu.");

                continue;
            }

            $user = AdminUser::query()->create([
                'username' => $account['username'],
                'name' => $account['name'],
                'email' => $account['email'],
                'password_hash' => Hash::make($password),
                'is_active' => true,
            ]);

            $user->syncRoles([$role]);
        }
    }
}
