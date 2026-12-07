@extends('layouts.admin')

@section('page_title', 'Manajemen Akun Admin & Role')

@section('content')
<div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
    <form action="{{ route('admin.pengguna.store') }}" method="POST" class="lg:col-span-5 rounded-lg border border-line bg-white p-5 space-y-4 self-start">
        @csrf
        <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-2.5">Buat Akun Pengelola Baru</h2>
        <x-forms.input name="name" label="Nama Lengkap Perangkat" required />
        <x-forms.input name="username" label="Username Login Individual" required />
        <x-forms.input name="email" label="Email Kedinasan" type="email" required />
        <x-forms.input name="password" label="Password (min. 10 karakter)" type="password" required />
        <x-forms.input name="password_confirmation" label="Konfirmasi Password" type="password" required />

        <div>
            <p class="mb-2 text-sm font-medium text-ink">Tetapkan Peran (Multi-Role) <span class="text-semantic-danger-text">*</span></p>
            <div class="space-y-2">
                @foreach($roles as $role)
                    <label class="flex items-start gap-2 text-sm text-ink cursor-pointer">
                        <input type="checkbox" name="roles[]" value="{{ $role->name }}" class="mt-0.5 h-4 w-4 rounded border-line-strong text-brand-green">
                        <span>
                            <strong>{{ $role->name }}</strong>
                            @if($role->description)
                                <span class="block text-xs text-ink-muted">{{ $role->description }}</span>
                            @endif
                        </span>
                    </label>
                @endforeach
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm font-medium text-ink cursor-pointer">
            <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-line-strong text-brand-green">
            <span>Akun Aktif</span>
        </label>

        <x-ui.button type="submit" variant="primary" class="w-full">Simpan Akun Admin</x-ui.button>
    </form>

    <div class="lg:col-span-7 rounded-lg border border-line bg-white overflow-hidden">
        <div class="border-b border-line px-5 py-4">
            <h2 class="font-heading text-base font-bold text-ink">Daftar Akun Pengelola</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 border-b border-line">Pengguna</th>
                        <th class="px-4 py-3 border-b border-line">Role</th>
                        <th class="px-4 py-3 border-b border-line">Status</th>
                        <th class="px-4 py-3 border-b border-line text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($users as $user)
                        <tr>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-ink">{{ $user->name }}</p>
                                <p class="text-xs text-ink-muted">{{ $user->username }} &bull; {{ $user->email }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-xs font-medium text-brand-forest">
                                {{ $user->getRoleNames()->implode(', ') ?: 'Belum tersedia' }}
                            </td>
                            <td class="px-4 py-3.5">
                                <x-ui.badge :tone="$user->is_active ? 'success' : 'danger'">
                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </x-ui.badge>
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <x-ui.button :href="route('admin.pengguna.edit', $user)" variant="neutral" size="sm">Edit</x-ui.button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-4 pb-4"><x-ui.pagination :paginator="$users" /></div>
    </div>
</div>
@endsection
