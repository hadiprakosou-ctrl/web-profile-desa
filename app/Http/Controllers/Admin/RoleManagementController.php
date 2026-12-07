<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleManagementController extends Controller
{
    private const BUILT_IN_ROLES = ['Super Admin', 'Admin Desa', 'Editor', 'Operator Data'];

    public function __construct(private readonly AuditLogService $audit) {}

    public function index(): View
    {
        $roles = Role::query()
            ->where('guard_name', 'admin')
            ->with('permissions')
            ->withCount('users')
            ->orderBy('name')
            ->get();
        $permissions = Permission::query()
            ->where('guard_name', 'admin')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Permission $permission) => str($permission->name)->before('.')->toString());

        $adminUser = Auth::guard('admin')->user();

        return view('admin.peran.index', compact('roles', 'permissions', 'adminUser'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->where('guard_name', 'admin')],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $role = Role::query()->create([
            'name' => trim($data['name']),
            'guard_name' => 'admin',
            'description' => $data['description'] ?? null,
        ]);

        $this->audit->record('create', 'roles', $role->id, "Membuat role {$role->name}");

        return redirect()->route('admin.peran.index')->with('success', 'Role berhasil dibuat. Atur permission role tersebut pada daftar di bawah.');
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->ensureManagedAdminRole($role);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->where('guard_name', 'admin')->ignore($role->id)],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        if (in_array($role->name, self::BUILT_IN_ROLES, true) && trim($data['name']) !== $role->name) {
            return back()->withErrors(['name' => 'Nama role bawaan sistem tidak dapat diubah.']);
        }

        $oldName = $role->name;
        $role->update(['name' => trim($data['name']), 'description' => $data['description'] ?? null]);
        $this->audit->record('update', 'roles', $role->id, "Memperbarui role {$oldName}", ['name' => $oldName], ['name' => $role->name]);

        return redirect()->route('admin.peran.index')->with('success', 'Role berhasil diperbarui.');
    }

    public function syncPermissions(Request $request, Role $role): RedirectResponse
    {
        $this->ensureManagedAdminRole($role);

        if ($role->name === 'Super Admin') {
            return back()->withErrors(['permissions' => 'Permission Super Admin selalu mencakup seluruh akses dan tidak dapat dibatasi.']);
        }

        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'admin')],
        ]);

        $oldPermissions = $role->permissions()->pluck('name')->sort()->values()->all();
        $role->syncPermissions($data['permissions'] ?? []);
        $newPermissions = $role->permissions()->pluck('name')->sort()->values()->all();

        $this->audit->record(
            'update_permissions',
            'roles',
            $role->id,
            "Memperbarui matriks permission role {$role->name}",
            ['permissions' => $oldPermissions],
            ['permissions' => $newPermissions],
        );

        return redirect()->route('admin.peran.index')->with('success', 'Matriks permission berhasil disimpan.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->ensureManagedAdminRole($role);

        if (in_array($role->name, self::BUILT_IN_ROLES, true)) {
            return back()->withErrors(['role' => 'Role bawaan sistem tidak dapat dihapus.']);
        }

        $assignedUsers = DB::table(config('permission.table_names.model_has_roles'))
            ->where('role_id', $role->id)
            ->where('model_type', (new AdminUser)->getMorphClass())
            ->exists();

        if ($assignedUsers) {
            return back()->withErrors(['role' => 'Lepaskan role dari seluruh akun admin sebelum menghapusnya.']);
        }

        $label = $role->name;
        $id = $role->id;
        $role->delete();
        $this->audit->record('delete', 'roles', $id, "Menghapus role {$label}");

        return redirect()->route('admin.peran.index')->with('success', 'Role berhasil dihapus.');
    }

    private function ensureManagedAdminRole(Role $role): void
    {
        abort_unless($role->guard_name === 'admin', 404);
    }
}
