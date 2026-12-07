@extends('layouts.guest-admin')

@section('title', 'Masuk Admin Dashboard')

@section('content')
<div class="rounded-lg border border-line bg-white p-6 sm:p-8 shadow-subtle">
    <div class="mb-6 text-center">
        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-md bg-brand-mist text-brand-forest">
            <x-ui.icon name="shield-check" class="w-6 h-6" />
        </div>
        <h1 class="font-heading text-xl font-bold text-ink">Portal Admin Pemerintah Desa</h1>
        <p class="mt-1 text-sm text-ink-muted">Desa Satria Mekar, Kecamatan Tambun Utara</p>
    </div>

    @if($errors->any())
        <x-ui.alert tone="danger" class="mb-5">
            {{ $errors->first() }}
        </x-ui.alert>
    @endif

    @if(session('success'))
        <x-ui.alert tone="success" class="mb-5">{{ session('success') }}</x-ui.alert>
    @endif

    <form action="{{ route('admin.login.attempt') }}" method="POST" class="space-y-4">
        @csrf

        <x-forms.input name="username" label="Username" autocomplete="username" required autofocus />
        <x-forms.input name="password" label="Password" type="password" autocomplete="current-password" required />

        <div class="text-right">
            <a href="{{ route('admin.password.request') }}" class="text-sm font-medium text-brand-green hover:underline">Lupa password?</a>
        </div>

        <label class="flex items-center gap-2 text-sm text-ink cursor-pointer">
            <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-line-strong text-brand-green focus:ring-brand-green">
            <span>Ingat sesi login pada perangkat ini</span>
        </label>

        <x-ui.button type="submit" variant="primary" size="lg" class="w-full">
            Masuk ke Dashboard
        </x-ui.button>
    </form>

    <div class="mt-6 border-t border-line pt-4 text-center">
        <a href="{{ route('home') }}" class="text-sm font-medium text-brand-green hover:underline">
            &larr; Kembali ke Website Publik
        </a>
    </div>
</div>
@endsection
