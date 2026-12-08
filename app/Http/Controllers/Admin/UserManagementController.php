<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveAdminUserRequest;
use App\Models\AdminUser;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function index(): View
    {
        $users = AdminUser::query()
            ->with('roles')
            ->orderBy('name')
            ->paginate(15);

        $roles = Role::query()->where('guard_name', 'admin')->orderBy('name')->get();

        return view('admin.pengguna.index', compact('users', 'roles'));
    }

    public function store(SaveAdminUserRequest $request): RedirectResponse
    {
        $user = AdminUser::query()->create([
            'name' => $request->validated('name'),
            'username' => $request->validated('username'),
            'email' => $request->validated('email'),
            'password_hash' => Hash::make($request->validated('password')),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $user->syncRoles($request->validated('roles'));

        $this->audit->record(
            action: 'create',
            entityType: 'admin_users',
            entityId: $user->id,
            summary: "Membuat akun admin {$user->username} dengan role: ".implode(', ', $request->validated('roles')),
            newValues: ['username' => $user->username, 'roles' => $request->validated('roles')],
        );

        return redirect()
            ->route('admin.pengguna.index')
            ->with('success', 'Akun pengelola berhasil dibuat.');
    }

    public function edit(AdminUser $adminUser): View
    {
        $adminUser->load('roles');
        $roles = Role::query()->where('guard_name', 'admin')->orderBy('name')->get();

        return view('admin.pengguna.edit', compact('adminUser', 'roles'));
    }

    public function update(SaveAdminUserRequest $request, AdminUser $adminUser): RedirectResponse
    {
        $actor = Auth::guard('admin')->user();
        if ($adminUser->hasRole('Super Admin', 'admin') && (! $actor || ! $actor->hasRole('Super Admin', 'admin'))) {
            abort(403, 'Hanya Super Admin yang berwenang mengubah akun Super Admin.');
        }

        $oldRoles = $adminUser->getRoleNames()->all();
        $isActive = $request->boolean('is_active');

        if ($actor && $actor->id === $adminUser->id && ! $isActive) {
            return redirect()
                ->route('admin.pengguna.edit', $adminUser)
                ->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $data = [
            'name' => $request->validated('name'),
            'username' => $request->validated('username'),
            'email' => $request->validated('email'),
            'is_active' => $isActive,
        ];

        if ($request->filled('password')) {
            $data['password_hash'] = Hash::make($request->validated('password'));
        }

        $adminUser->update($data);
        $adminUser->syncRoles($request->validated('roles'));

        if ((! $isActive || $request->filled('password')) && config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $adminUser->id)
                ->delete();
        }

        $this->audit->record(
            action: 'update',
            entityType: 'admin_users',
            entityId: $adminUser->id,
            summary: "Memperbarui akun admin {$adminUser->username}",
            oldValues: ['roles' => $oldRoles],
            newValues: ['roles' => $request->validated('roles'), 'is_active' => $isActive],
        );

        return redirect()
            ->route('admin.pengguna.index')
            ->with('success', 'Data akun admin berhasil diperbarui.');
    }
}
