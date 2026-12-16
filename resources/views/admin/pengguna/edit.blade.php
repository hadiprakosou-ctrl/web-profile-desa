@extends('layouts.admin')

@section('page_title', 'Edit Akun Admin: '.$adminUser->username)
@section('back_url', route('admin.pengguna.index'))
@section('back_label', 'Akun Admin')
@section('back_short_label', 'Akun')

@section('content')
<form action="{{ route('admin.pengguna.update', $adminUser) }}" method="POST" class="max-w-2xl rounded-lg border border-line bg-white p-6 space-y-5">
    @csrf
    @method('PUT')

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-forms.input name="name" label="Nama Lengkap" :value="$adminUser->name" required />
        <x-forms.input name="username" label="Username" :value="$adminUser->username" required />
    </div>

    <x-forms.input name="email" label="Email Kedinasan" type="email" :value="$adminUser->email" required />

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-forms.input name="password" label="Password Baru (Kosongkan jika tidak ubah)" type="password" />
        <x-forms.input name="password_confirmation" label="Konfirmasi Password Baru" type="password" />
    </div>

    <div>
        <p class="mb-2 text-sm font-medium text-ink">Peran (Multi-Role) <span class="text-semantic-danger-text">*</span></p>
        <div class="space-y-2">
            @foreach($roles as $role)
                <label class="flex items-start gap-2 text-sm text-ink cursor-pointer">
                    <input type="checkbox" name="roles[]" value="{{ $role->name }}" {{ $adminUser->hasRole($role->name, 'admin') ? 'checked' : '' }} class="mt-0.5 h-4 w-4 rounded border-line-strong text-brand-green">
                    <span><strong>{{ $role->name }}</strong></span>
                </label>
            @endforeach
        </div>
    </div>

    <label class="flex items-center gap-2 text-sm font-medium text-ink cursor-pointer">
        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $adminUser->is_active) ? 'checked' : '' }} class="h-4 w-4 rounded border-line-strong text-brand-green">
        <span>Akun Aktif</span>
    </label>

    <div class="flex items-center justify-between border-t border-line pt-5">
        <a href="{{ route('admin.pengguna.index') }}" class="text-sm font-medium text-ink-muted hover:text-ink">&larr; Kembali</a>
        <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
    </div>
</form>
@endsection
