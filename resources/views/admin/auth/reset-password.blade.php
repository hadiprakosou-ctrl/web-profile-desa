@extends('layouts.guest-admin')

@section('title', 'Atur Password Baru')

@section('content')
<div class="rounded-lg border border-line bg-white p-6 sm:p-8 shadow-subtle">
    <h1 class="font-heading text-xl font-bold text-ink">Atur Password Baru</h1>
    <p class="mt-2 text-sm text-ink-muted">Gunakan password minimal 10 karakter.</p>

    @if($errors->any())
        <x-ui.alert tone="danger" class="mt-5">{{ $errors->first() }}</x-ui.alert>
    @endif

    <form action="{{ route('admin.password.update') }}" method="POST" class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-forms.input name="email" label="Email Admin" type="email" :value="$email" autocomplete="email" required />
        <x-forms.input name="password" label="Password Baru" type="password" autocomplete="new-password" required />
        <x-forms.input name="password_confirmation" label="Ulangi Password Baru" type="password" autocomplete="new-password" required />
        <x-ui.button type="submit" variant="primary" class="w-full">Simpan Password Baru</x-ui.button>
    </form>
</div>
@endsection
