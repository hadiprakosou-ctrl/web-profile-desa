@extends('layouts.public')

@section('title', 'Pengajuan Surat Online | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satriamekar'))
@section('meta_description', 'Layanan pengajuan surat keterangan dan surat pengantar warga Desa Satriamekar secara daring tanpa login.')

@section('content')
<div class="border-b border-line bg-surface-alt py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[['label' => 'Pelayanan Masyarakat'], ['label' => 'Pengajuan Surat Online']]" />
        <div class="mt-2">
            <h1 class="font-heading text-2xl font-bold text-ink sm:text-[32px]">Pelayanan Masyarakat &amp; Pengajuan Surat Online</h1>
            <p class="mt-2 max-w-3xl text-sm leading-relaxed text-ink-muted">
                Ajukan 12 jenis surat keterangan dan pengantar desa tanpa login. Unggah berkas persyaratan ke penyimpanan aman, lalu tunggu kabar melalui WhatsApp dari petugas desa saat surat selesai dan siap diambil.
            </p>
        </div>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 py-8 sm:px-6 sm:py-10 lg:px-8 space-y-8">
    @if(session('success'))
        <div class="rounded-lg border border-semantic-success-border bg-semantic-success-bg px-5 py-4 text-sm text-semantic-success-text" role="status">
            <p class="font-semibold">Pengajuan Berhasil Dikirim!</p>
            <p class="mt-1">{{ session('success') }}</p>
        </div>
    @endif

    {{-- Alur Singkat 4 Langkah --}}
    <div class="rounded-lg border border-line bg-white p-5 sm:p-6">
        <h2 class="font-heading text-base font-bold text-ink">Alur Pelayanan Surat Desa</h2>
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 text-sm">
            <div class="rounded-md border border-line bg-surface-alt p-3.5">
                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-brand-forest text-xs font-bold text-white">1</span>
                <p class="mt-2 font-semibold text-ink">Pilih Jenis Surat</p>
                <p class="mt-1 text-xs text-ink-muted">Pilih 1 dari 12 layanan surat desa tanpa perlu akun login.</p>
            </div>
            <div class="rounded-md border border-line bg-surface-alt p-3.5">
                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-brand-forest text-xs font-bold text-white">2</span>
                <p class="mt-2 font-semibold text-ink">Isi Data &amp; Unggah Syarat</p>
                <p class="mt-1 text-xs text-ink-muted">Isi data pemohon 1x, lengkapi formulir khusus, &amp; unggah berkas PDF/JPG/PNG.</p>
            </div>
            <div class="rounded-md border border-line bg-surface-alt p-3.5">
                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-brand-forest text-xs font-bold text-white">3</span>
                <p class="mt-2 font-semibold text-ink">Pemeriksaan Petugas Desa</p>
                <p class="mt-1 text-xs text-ink-muted">Perangkat desa memverifikasi kesesuaian data &amp; berkas persyaratan Anda.</p>
            </div>
            <div class="rounded-md border border-line bg-surface-alt p-3.5">
                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-brand-green text-xs font-bold text-white">4</span>
                <p class="mt-2 font-semibold text-ink">Kabar WhatsApp &amp; Ambil Surat</p>
                <p class="mt-1 text-xs text-ink-muted">Setelah disetujui, Anda dikabari lewat WhatsApp untuk mengambil surat di kantor desa.</p>
            </div>
        </div>
    </div>

    {{-- Katalog 12 Jenis Surat --}}
    <div>
        <div class="mb-4 flex items-center justify-between">
            <h2 class="font-heading text-xl font-bold text-ink">Pilih Jenis Surat ({{ $letterTypes->count() }} Layanan)</h2>
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach($letterTypes as $type)
                <article class="flex h-full flex-col justify-between rounded-lg border border-line bg-white p-5 transition-colors hover:border-brand-green">
                    <div>
                        <div class="mb-3 flex flex-wrap items-center gap-1.5">
                            <x-ui.badge tone="mist">{{ $type->category }}</x-ui.badge>
                            @if($type->is_priority)
                                <x-ui.badge tone="success">Prioritas Layanan</x-ui.badge>
                            @endif
                            @if($type->requires_special_verification)
                                <x-ui.badge tone="warning">Verifikasi Khusus</x-ui.badge>
                            @endif
                        </div>
                        <h3 class="font-heading text-lg font-bold text-ink">{{ $type->name }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-muted">{{ $type->description }}</p>
                    </div>

                    <div class="mt-5 border-t border-line pt-4 space-y-3">
                        <div class="flex items-center justify-between text-xs text-ink-muted">
                            <span>{{ $type->requirements_count }} dokumen persyaratan</span>
                            <span>Pengambilan di Kantor Desa</span>
                        </div>
                        <x-ui.button :href="route('pelayanan.surat.create', $type->slug)" variant="primary" class="w-full">
                            <span>Ajukan {{ $type->short_name }}</span>
                            <x-ui.icon name="arrow-right" class="w-4 h-4" />
                        </x-ui.button>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</div>
@endsection
