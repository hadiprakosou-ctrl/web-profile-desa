@extends('layouts.public')

@section('title', 'Pengaduan Masyarakat | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satriamekar'))
@section('meta_description', 'Layanan penyampaian pengaduan, keluhan layanan, dan aspirasi warga Desa Satriamekar secara daring tanpa login beserta pelacakan tindak lanjut.')

@section('content')
<div class="border-b border-line bg-surface-alt py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[['label' => 'Pelayanan Masyarakat', 'url' => ($letterSubmissionEnabled ?? true) ? route('pelayanan.surat.index') : null], ['label' => 'Pengaduan Masyarakat']]" />
        <div class="mt-2">
            <h1 class="font-heading text-2xl font-bold text-ink sm:text-[32px]">Layanan Pengaduan &amp; Aspirasi Masyarakat</h1>
            <p class="mt-2 max-w-3xl text-sm leading-relaxed text-ink-muted">
                Sampaikan laporan infrastruktur, kebersihan lingkungan, pelayanan desa, maupun usulan perbaikan wilayah tanpa login. Identitas pelapor dilindungi dan seluruh lampiran disimpan di penyimpanan privat terenkripsi.
            </p>
        </div>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 py-8 sm:px-6 sm:py-10 lg:px-8 space-y-8">
    @if(session('success'))
        <div class="rounded-lg border border-semantic-success-border bg-semantic-success-bg px-5 py-4 text-sm text-semantic-success-text" role="status">
            <p class="font-semibold">Pengaduan Berhasil Dikirim!</p>
            <p class="mt-1">{{ session('success') }}</p>
        </div>
    @endif

    {{-- Ringkasan Kinerja Penanganan --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-lg border border-line bg-white p-4">
            <p class="text-xs font-medium text-ink-muted">Total Aduan Tercatat</p>
            <p class="mt-1 font-heading text-2xl font-bold text-ink tabular-nums">{{ number_format($stats['total'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-lg border border-line bg-white p-4">
            <p class="text-xs font-medium text-ink-muted">Dalam Verifikasi / Tindak Lanjut</p>
            <p class="mt-1 font-heading text-2xl font-bold text-brand-forest tabular-nums">{{ number_format($stats['in_progress'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-lg border border-line bg-white p-4">
            <p class="text-xs font-medium text-ink-muted">Selesai Ditindaklanjuti</p>
            <p class="mt-1 font-heading text-2xl font-bold text-brand-green tabular-nums">{{ number_format($stats['resolved'], 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
        {{-- Kolom Kiri: Formulir Pengaduan --}}
        <div class="lg:col-span-7">
            <section class="rounded-lg border border-line bg-white p-5 sm:p-6">
                <h2 class="font-heading text-lg font-bold text-ink border-b border-line pb-3">Formulir Sampaikan Pengaduan / Aspirasi</h2>

                @if($errors->any())
                    <div class="mt-4 rounded-md border border-semantic-danger-border bg-semantic-danger-bg p-3.5 text-sm text-semantic-danger-text" role="alert">
                        <p class="font-semibold">Mohon periksa kembali isian berikut:</p>
                        <ul class="mt-1.5 list-disc pl-5 text-xs space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('pelayanan.pengaduan.store') }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="complaint_category" class="mb-1.5 block text-sm font-medium text-ink">
                                Kategori Laporan <span class="text-semantic-danger-text">*</span>
                            </label>
                            <select id="complaint_category" name="category" required
                                    class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                                <option value="">-- Pilih Kategori --</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->value }}" @selected(old('category') === $category->value)>
                                        {{ $category->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="complaint_unit" class="mb-1.5 block text-sm font-medium text-ink">
                                Wilayah Terkait (Opsional)
                            </label>
                            <select id="complaint_unit" name="administrative_unit_id"
                                    class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                                <option value="">-- Umum / Seluruh Desa --</option>
                                @foreach($units as $unit)
                                    <option value="{{ $unit->id }}" @selected((int) old('administrative_unit_id') === $unit->id)>
                                        {{ $unit->unit_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="complaint_title" class="mb-1.5 block text-sm font-medium text-ink">
                            Judul Singkat Pengaduan <span class="text-semantic-danger-text">*</span>
                        </label>
                        <input id="complaint_title" type="text" name="title" value="{{ old('title') }}" required maxlength="180"
                               placeholder="Contoh: Lampu penerangan jalan mati di Jl. Raya Pisangan"
                               class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                    </div>

                    <div>
                        <label for="complaint_location" class="mb-1.5 block text-sm font-medium text-ink">
                            Patokan Lokasi Kejadian (Opsional)
                        </label>
                        <input id="complaint_location" type="text" name="location_note" value="{{ old('location_note') }}" maxlength="255"
                               placeholder="Contoh: RT 002 / RW 003 dekat SDN Satriamekar 01"
                               class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                    </div>

                    <div>
                        <label for="complaint_description" class="mb-1.5 block text-sm font-medium text-ink">
                            Uraian Lengkap &amp; Kronologi <span class="text-semantic-danger-text">*</span>
                        </label>
                        <textarea id="complaint_description" name="description" rows="4" required maxlength="3000"
                                  placeholder="Jelaskan kondisi di lapangan, sejak kapan terjadi, dan harapan tindak lanjut..."
                                  class="w-full rounded border border-line-strong bg-white px-3 py-2.5 text-sm text-ink focus:border-brand-green focus:outline-none">{{ old('description') }}</textarea>
                    </div>

                    <div class="border-t border-line pt-4 space-y-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-brand-forest">Identitas Pelapor (Terlindung &amp; Privat)</p>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="reporter_name" class="mb-1.5 block text-sm font-medium text-ink">
                                    Nama Pelapor <span class="text-semantic-danger-text">*</span>
                                </label>
                                <input id="reporter_name" type="text" name="reporter_name" value="{{ old('reporter_name') }}" required maxlength="120"
                                       class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                            </div>
                            <div>
                                <label for="reporter_whatsapp" class="mb-1.5 block text-sm font-medium text-ink">
                                    Nomor WhatsApp Aktif <span class="text-semantic-danger-text">*</span>
                                </label>
                                <input id="reporter_whatsapp" type="tel" name="reporter_whatsapp" value="{{ old('reporter_whatsapp') }}" required
                                       placeholder="0812xxxxxxxx"
                                       class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                                <p class="mt-1 text-[11px] text-ink-muted">Dienkripsi; digunakan petugas bila perlu konfirmasi/kabar tindak lanjut via WhatsApp.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="reporter_email" class="mb-1.5 block text-sm font-medium text-ink">
                                    Email (Opsional)
                                </label>
                                <input id="reporter_email" type="email" name="reporter_email" value="{{ old('reporter_email') }}" maxlength="150"
                                       class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                            </div>
                            <div>
                                <label for="complaint_attachment" class="mb-1.5 block text-sm font-medium text-ink">
                                    Lampiran Foto / Dokumen (Opsional)
                                </label>
                                <input id="complaint_attachment" type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png"
                                       class="block w-full rounded border border-line-strong bg-white px-3 py-2 text-xs text-ink">
                                <p class="mt-1 text-[11px] text-ink-muted">PDF/JPG/PNG maks. 4 MB, disimpan di penyimpanan privat.</p>
                            </div>
                        </div>

                        <label class="flex items-start gap-2.5 text-xs text-ink cursor-pointer">
                            <input type="checkbox" name="is_anonymous" value="1" {{ old('is_anonymous') ? 'checked' : '' }}
                                   class="mt-0.5 h-4 w-4 rounded border-line-strong text-brand-green">
                            <span>Samarkan nama saya sebagai <strong>Warga Anonim</strong> apabila ringkasan pengaduan ini diterbitkan ke papan tindak lanjut publik.</span>
                        </label>

                        <label class="flex items-start gap-2.5 text-xs text-ink cursor-pointer">
                            <input type="checkbox" name="privacy_consent" value="1" {{ old('privacy_consent', true) ? 'checked' : '' }} required
                                   class="mt-0.5 h-4 w-4 rounded border-line-strong text-brand-green">
                            <span>Saya menyatakan laporan ini benar dan menyetujui data saya diproses Pemerintah Desa sesuai <a href="{{ route('kebijakan-privasi') }}" class="text-brand-forest underline">Kebijakan Privasi</a>. <span class="text-semantic-danger-text">*</span></span>
                        </label>
                    </div>

                    <div class="pt-2">
                        <x-ui.button type="submit" variant="primary" size="lg" class="w-full sm:w-auto">
                            Kirim Pengaduan Sekarang
                        </x-ui.button>
                    </div>
                </form>
            </section>
        </div>

        {{-- Kolom Kanan: Ringkasan Tindak Lanjut Publik (Teranonim) --}}
        <div class="lg:col-span-5 space-y-5">
            <section class="rounded-lg border border-line bg-white p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-3">
                    <div>
                        <h2 class="font-heading text-base font-bold text-ink">Ringkasan Tindak Lanjut Publik</h2>
                        <p class="mt-0.5 text-xs text-ink-muted">Laporan yang telah diverifikasi dan disetujui Editor untuk transparansi publik (tanpa data pribadi pelapor).</p>
                    </div>
                </div>

                <form action="{{ route('pelayanan.pengaduan.index') }}" method="GET" class="mt-4 flex gap-2">
                    <select name="kategori" aria-label="Filter kategori pengaduan"
                            class="min-h-[38px] flex-1 rounded border border-line-strong bg-white px-2.5 text-xs text-ink">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->value }}" @selected($selectedCategory === $category->value)>
                                {{ $category->label() }}
                            </option>
                        @endforeach
                    </select>
                    <x-ui.button type="submit" variant="secondary" size="sm">Filter</x-ui.button>
                </form>

                <div class="mt-4 space-y-3">
                    @forelse($publicSummaries as $item)
                        <article class="rounded-md border border-line bg-surface-alt p-4 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono text-[11px] font-semibold text-brand-forest">{{ $item->ticket_code }}</span>
                                <x-ui.badge :tone="$item->status->badgeTone()" :icon="$item->status->icon()">
                                    {{ $item->status->label() }}
                                </x-ui.badge>
                            </div>
                            <h3 class="font-heading text-sm font-bold text-ink">{{ $item->title }}</h3>
                            <p class="text-[11px] text-ink-muted">
                                {{ $item->category->label() }}
                                @if($item->administrativeUnit)
                                    &bull; {{ $item->administrativeUnit->unit_name }}
                                @endif
                                &bull; Oleh {{ $item->publicReporterLabel() }}
                            </p>
                            @if($item->admin_response)
                                <div class="rounded border border-line bg-white p-2.5 text-xs text-ink">
                                    <span class="font-semibold text-brand-forest">Tanggapan Desa:</span>
                                    {{ \Illuminate\Support\Str::limit($item->admin_response, 220) }}
                                </div>
                            @endif
                        </article>
                    @empty
                        <div class="rounded-md border border-dashed border-line-strong p-6 text-center text-xs text-ink-muted">
                            Belum ada ringkasan tindak lanjut pengaduan yang dipublikasikan pada kategori ini.
                        </div>
                    @endforelse
                </div>

                @if($publicSummaries->hasPages())
                    <div class="mt-4">
                        {{ $publicSummaries->links() }}
                    </div>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
