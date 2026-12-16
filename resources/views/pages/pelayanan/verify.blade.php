@extends('layouts.public')

@section('title', 'Verifikasi Keaslian Surat | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satriamekar'))
@section('noindex', 'true')

@section('content')
<div class="mx-auto max-w-2xl px-4 py-12 sm:px-6">
    <div class="rounded-lg border border-line bg-white p-6 sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-wider text-brand-green">Portal Verifikasi Dokumen Resmi</p>
        <h1 class="mt-1 font-heading text-2xl font-bold text-ink">Verifikasi Keaslian Surat Desa</h1>

        @if($application && $application->official_letter_number)
            <div class="mt-5 rounded-md border border-semantic-success-border bg-semantic-success-bg p-4 text-sm text-semantic-success-text">
                <strong>Dokumen Terdaftar Sah</strong> di sistem administrasi {{ $villageProfile?->official_name ?? 'Pemerintah Desa Satriamekar' }}.
            </div>

            <dl class="mt-5 divide-y divide-line border-y border-line text-sm">
                <div class="flex justify-between py-2.5 gap-4">
                    <dt class="text-ink-muted">Nomor Surat</dt>
                    <dd class="font-semibold text-ink text-right">{{ $application->official_letter_number }}</dd>
                </div>
                <div class="flex justify-between py-2.5 gap-4">
                    <dt class="text-ink-muted">Jenis Surat</dt>
                    <dd class="font-medium text-ink text-right">{{ $application->letterType?->name }}</dd>
                </div>
                <div class="flex justify-between py-2.5 gap-4">
                    <dt class="text-ink-muted">Atas Nama</dt>
                    <dd class="font-medium text-ink text-right">{{ \Illuminate\Support\Str::mask($application->applicant_name, '*', 2, max(0, strlen($application->applicant_name) - 4)) }}</dd>
                </div>
                <div class="flex justify-between py-2.5 gap-4">
                    <dt class="text-ink-muted">Tanggal Disetujui</dt>
                    <dd class="text-ink text-right tabular-nums">{{ $application->approved_at?->translatedFormat('d F Y') }}</dd>
                </div>
                <div class="flex justify-between py-2.5 gap-4">
                    <dt class="text-ink-muted">Status</dt>
                    <dd class="font-semibold text-brand-forest text-right">{{ $application->status->label() }}</dd>
                </div>
            </dl>
        @else
            <div class="mt-5 rounded-md border border-semantic-danger-border bg-semantic-danger-bg p-4 text-sm text-semantic-danger-text">
                Kode verifikasi <code>{{ e($verificationCode) }}</code> tidak ditemukan atau surat belum diterbitkan secara resmi.
            </div>
        @endif

        <div class="mt-6">
            <x-ui.button :href="route('pelayanan.surat.index')" variant="secondary" size="sm">Kembali ke Layanan Surat</x-ui.button>
        </div>
    </div>
</div>
@endsection
