@extends('layouts.admin')

@section('page_title', 'Manajemen Role & Permission')

@section('content')
<div class="space-y-6">
    @if(session('success'))
        <x-ui.alert tone="success">{{ session('success') }}</x-ui.alert>
    @endif
    @if($errors->any())
        <x-ui.alert tone="danger">{{ $errors->first() }}</x-ui.alert>
    @endif

    @if($adminUser?->can('roles.manage'))
        <form action="{{ route('admin.peran.store') }}" method="POST" class="rounded-lg border border-line bg-white p-5">
            @csrf
            <h2 class="font-heading text-base font-bold text-ink">Buat Role Baru</h2>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <x-forms.input name="name" label="Nama Role" required />
                <div class="sm:col-span-2">
                    <x-forms.input name="description" label="Deskripsi" />
                </div>
            </div>
            <div class="mt-4 flex justify-end"><x-ui.button type="submit" variant="primary">Buat Role</x-ui.button></div>
        </form>
    @endif

    @foreach($roles as $role)
        <section class="rounded-lg border border-line bg-white p-5 sm:p-6 space-y-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="font-heading text-lg font-bold text-ink">{{ $role->name }}</h2>
                    <p class="mt-1 text-xs text-ink-muted">{{ $role->users_count }} akun menggunakan role ini.</p>
                </div>
                @if(!in_array($role->name, ['Super Admin', 'Admin Desa', 'Editor', 'Operator Data'], true) && $role->users_count === 0)
                    @if($adminUser?->can('roles.manage'))
                        <form action="{{ route('admin.peran.destroy', $role) }}" method="POST" @submit="if (! confirm('Hapus role {{ $role->name }}?')) $event.preventDefault()">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" variant="danger" size="sm">Hapus Role</x-ui.button>
                        </form>
                    @endif
                @endif
            </div>

            @if($adminUser?->can('roles.manage'))
                @if($role->name !== 'Super Admin')
                    <form action="{{ route('admin.peran.update', $role) }}" method="POST" class="grid grid-cols-1 gap-3 border-t border-line pt-4 sm:grid-cols-3">
                        @csrf
                        @method('PUT')
                        <x-forms.input name="name" label="Nama Role" :value="$role->name" :readonly="in_array($role->name, ['Super Admin', 'Admin Desa', 'Editor', 'Operator Data'], true)" required />
                        <div class="sm:col-span-2 flex items-end gap-3">
                            <div class="flex-1"><x-forms.input name="description" label="Deskripsi" :value="$role->description" /></div>
                            <x-ui.button type="submit" variant="secondary">Simpan Identitas</x-ui.button>
                        </div>
                    </form>
                @endif
            @endif

            @if($adminUser?->can('permissions.manage'))
                @if($role->name === 'Super Admin')
                    <p class="border-t border-line pt-4 text-sm text-ink-muted">Super Admin selalu memiliki seluruh permission sistem.</p>
                @else
                    <form action="{{ route('admin.peran.permissions.update', $role) }}" method="POST" class="border-t border-line pt-4">
                        @csrf
                        @method('PUT')
                        <h3 class="font-heading text-sm font-bold text-ink">Matriks Permission</h3>
                        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                            @foreach($permissions as $group => $groupPermissions)
                                <fieldset class="rounded-md border border-line p-4">
                                    <legend class="px-1 text-sm font-semibold capitalize text-brand-forest">{{ str_replace('_', ' ', $group) }}</legend>
                                    <div class="space-y-2">
                                        @foreach($groupPermissions as $permission)
                                            <label class="flex items-start gap-2 text-sm text-ink">
                                                <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked($role->permissions->contains('id', $permission->id)) class="mt-0.5 h-4 w-4 rounded border-line-strong text-brand-green">
                                                <span>
                                                    <span class="font-medium">{{ $permission->name }}</span>
                                                    @if($permission->description)
                                                        <span class="block text-xs text-ink-muted">{{ $permission->description }}</span>
                                                    @endif
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @endforeach
                        </div>
                        <div class="mt-4 flex justify-end"><x-ui.button type="submit" variant="primary">Simpan Permission</x-ui.button></div>
                    </form>
                @endif
            @else
                <p class="border-t border-line pt-4 text-sm text-ink-muted">Permission: {{ $role->permissions->pluck('name')->implode(', ') ?: 'Belum ada' }}</p>
            @endif
        </section>
    @endforeach
</div>
@endsection
