@extends('layouts.guest-admin')

@section('title', 'Lupa Password Admin')

@section('content')
<div class="rounded-lg border border-line bg-white p-6 sm:p-8 shadow-subtle">
    <h1 class="font-heading text-xl font-bold text-ink">Ganti Password Admin</h1>
    <p class="mt-2 text-sm text-ink-muted">Masukkan email akun admin. Jika terdaftar, kami akan mengirim tautan penggantian password.</p>

    @if(session('status'))
        <x-ui.alert tone="success" class="mt-5">{{ session('status') }}</x-ui.alert>
    @endif

    @if($errors->any())
        <x-ui.alert tone="danger" class="mt-5">{{ $errors->first() }}</x-ui.alert>
    @endif

    <form action="{{ route('admin.password.email') }}" method="POST" class="mt-6 space-y-4">
        @csrf
        <x-forms.input name="email" label="Email Admin" type="email" autocomplete="email" required />
        <x-ui.button type="submit" variant="primary" class="w-full">Kirim Tautan Reset</x-ui.button>
    </form>

    <div class="mt-6 border-t border-line pt-4 text-center">
        <a href="{{ route('admin.login') }}" class="text-sm font-medium text-brand-green hover:underline">Kembali ke Login</a>
    </div>
</div>
@endsection
