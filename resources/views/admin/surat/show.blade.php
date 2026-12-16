@extends('layouts.admin')

@php
    $adminUser = Auth::guard('admin')->user();
    $canVerify = (bool) $adminUser?->hasAnyPermission(['letters.verify', 'letters.approve']);
    $canApprove = (bool) $adminUser?->can('letters.approve');

    $status = $application->status;
    $isSubmitted = $status === \App\Enums\LetterApplicationStatus::Submitted;
    $isUnderReview = $status === \App\Enums\LetterApplicationStatus::UnderReview;
    $isRevisionRequested = $status === \App\Enums\LetterApplicationStatus::RevisionRequested;
    $isPendingDecision = $isSubmitted || $isUnderReview || $isRevisionRequested;

    $isApprovedReady = in_array($status, [
        \App\Enums\LetterApplicationStatus::Approved,
        \App\Enums\LetterApplicationStatus::ReadyForPickup,
    ], true);
    $isCompleted = $status === \App\Enums\LetterApplicationStatus::Completed;
    $isRejected = $status === \App\Enums\LetterApplicationStatus::Rejected;
    $isCancelled = $status === \App\Enums\LetterApplicationStatus::Cancelled;

    $docsTotal = $application->documents->count();
    $docsValid = $application->documents->where('verification_status', \App\Enums\LetterDocumentStatus::Valid)->count();

    // 4 tahap progres sederhana: Pemeriksaan -> Keputusan -> Pemberitahuan -> Selesai
    $progressSteps = [
        [
            'label' => 'Pemeriksaan',
            'state' => ($isSubmitted || $isRevisionRequested) ? 'active' : 'done',
        ],
        [
            'label' => 'Keputusan',
            'state' => $isUnderReview ? 'active' : ($isPendingDecision ? 'pending' : ($isRejected || $isCancelled ? 'stopped' : 'done')),
        ],
        [
            'label' => 'Pemberitahuan',
            'state' => $isApprovedReady ? 'active' : ($isCompleted ? 'done' : ($isRejected || $isCancelled ? 'stopped' : 'pending')),
        ],
        [
            'label' => 'Selesai',
            'state' => $isCompleted ? 'done' : ($isRejected || $isCancelled ? 'stopped' : 'pending'),
        ],
    ];

    $defaultDecisionTab = old('rejection_reason') || $errors->has('rejection_reason')
        ? 'reject'
        : (old('revision_note') || $errors->has('revision_note') ? 'revision' : 'approve');
@endphp

@section('page_title', 'Pengajuan Surat '.$application->registration_number)
@section('focus_workspace', 'true')
@section('back_url', route('admin.surat.index'))
@section('back_label', 'Antrean Surat')
@section('back_short_label', 'Antrean')

@section('header_breadcrumb')
    <span class="hidden md:inline">Pelayanan</span>
    <span class="hidden md:inline mx-1.5 text-line-strong">/</span>
    <span class="hidden sm:inline">Pengajuan Surat</span>
    <span class="hidden sm:inline mx-1.5 text-line-strong">/</span>
    <span class="font-mono font-bold text-ink">{{ $application->registration_number }}</span>
@endsection

@section('header_actions')
    @if($isApprovedReady || $isCompleted)
        <x-ui.button :href="route('admin.surat.cetak', $application)" variant="primary" size="sm" target="_blank">
            <x-ui.icon name="file-text" class="w-4 h-4" />
            <span class="hidden sm:inline">Cetak Surat (A4)</span>
            <span class="sm:hidden">Cetak</span>
        </x-ui.button>
    @elseif($isPendingDecision)
        <x-ui.button :href="route('admin.surat.cetak', $application)" variant="neutral" size="sm" target="_blank">
            <x-ui.icon name="eye" class="w-4 h-4" />
            <span class="hidden sm:inline">Pratinjau Draf</span>
            <span class="sm:hidden">Draf</span>
        </x-ui.button>
    @endif
@endsection

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    {{-- Ringkasan Surat & Progres Satu Baris --}}
    <section class="rounded-lg border border-line bg-white px-5 py-4 space-y-3.5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0 space-y-1">
                <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                    <span class="font-medium text-brand-forest">{{ $application->letterType?->name }}</span>
                    @if($application->letterType?->requires_special_verification)
                        <span class="rounded bg-semantic-warning-bg px-1.5 py-0.5 text-[11px] font-semibold text-semantic-warning-text">Verifikasi Khusus</span>
                    @endif
                </div>
                <h1 class="font-heading text-xl font-bold text-ink leading-snug">{{ $application->applicant_name }}</h1>
                <p class="text-xs text-ink-muted flex flex-wrap items-center gap-x-2.5 gap-y-1 tabular-nums">
                    <span class="font-mono font-semibold text-ink">{{ $application->registration_number }}</span>
                    <span aria-hidden="true">&middot;</span>
                    <span>Masuk {{ $application->submitted_at?->translatedFormat('d M Y, H:i') }}</span>
                    <span aria-hidden="true">&middot;</span>
                    <span>WA {{ $application->whatsapp_number }}</span>
                </p>
            </div>

            <div class="shrink-0">
                <x-ui.badge :tone="$status->badgeTone()" :icon="$status->icon()">
                    {{ $status->label() }}
                </x-ui.badge>
            </div>
        </div>

        {{-- Satu baris tahap progres (tanpa kartu per tahap) --}}
        <ol aria-label="Progres pengajuan surat" class="flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-line pt-3 text-xs">
            @foreach($progressSteps as $idx => $step)
                @php
                    $dotClass = match ($step['state']) {
                        'active' => 'bg-brand-forest text-white',
                        'done' => 'bg-brand-green text-white',
                        'stopped' => 'bg-semantic-danger-text text-white',
                        default => 'bg-surface-alt text-ink-muted border border-line-strong',
                    };
                    $labelClass = match ($step['state']) {
                        'active' => 'font-bold text-brand-forest border-b-2 border-brand-forest pb-0.5',
                        'done' => 'font-medium text-ink',
                        'stopped' => 'font-semibold text-semantic-danger-text',
                        default => 'text-ink-muted',
                    };
                @endphp
                <li class="inline-flex items-center gap-2">
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $dotClass }}">
                        {{ $step['state'] === 'done' ? '✓' : ($idx + 1) }}
                    </span>
                    <span class="{{ $labelClass }}">{{ $step['label'] }}</span>
                </li>
                @if(! $loop->last)
                    <li class="hidden sm:inline text-line-strong select-none" aria-hidden="true">&rarr;</li>
                @endif
            @endforeach
        </ol>
    </section>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
        {{-- Isi Utama (1 kolom terpadu: Data Pemohon, Keterangan Khusus, & Berkas Persyaratan) --}}
        <div class="lg:col-span-7">
            <section class="rounded-lg border border-line bg-white divide-y divide-line" x-data="{ showSensitiveId: false }">
                {{-- Bagian 1: Data Pemohon --}}
                <div class="p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-line">
                        <h2 class="font-heading text-sm font-bold uppercase tracking-wider text-ink">Data Pemohon</h2>
                        @if($canVerify)
                            <button type="button"
                                    @click="showSensitiveId = !showSensitiveId"
                                    class="inline-flex min-h-[32px] items-center gap-1.5 rounded border border-line bg-surface-alt px-2.5 text-xs font-medium text-ink hover:border-brand-green hover:bg-brand-mist">
                                <x-ui.icon name="eye" class="w-3.5 h-3.5 text-ink-muted" />
                                <span x-text="showSensitiveId ? 'Sembunyikan NIK & KK' : 'Tampilkan NIK & KK'">Tampilkan NIK &amp; KK</span>
                            </button>
                        @endif
                    </div>

                    <dl class="divide-y divide-line/70 text-sm">
                        <div class="py-2.5 sm:grid sm:grid-cols-12 sm:gap-3">
                            <dt class="text-xs font-medium text-ink-muted sm:col-span-4">Nama Lengkap</dt>
                            <dd class="mt-0.5 sm:mt-0 font-semibold text-ink sm:col-span-8">{{ $application->applicant_name }}</dd>
                        </div>
                        <div class="py-2.5 sm:grid sm:grid-cols-12 sm:gap-3">
                            <dt class="text-xs font-medium text-ink-muted sm:col-span-4">NIK &amp; Nomor KK</dt>
                            <dd class="mt-0.5 sm:mt-0 font-mono text-xs sm:col-span-8">
                                @if($canVerify)
                                    <div x-show="!showSensitiveId" class="text-ink-muted space-y-0.5">
                                        <div>NIK: {{ $application->maskedNik() }}</div>
                                        <div>KK: {{ $application->maskedKk() }}</div>
                                    </div>
                                    <div x-show="showSensitiveId" x-cloak class="font-semibold text-ink space-y-0.5">
                                        <div>NIK: {{ $application->decryptedNik() }}</div>
                                        <div>KK: {{ $application->decryptedKk() }}</div>
                                    </div>
                                @else
                                    <div class="text-ink-muted space-y-0.5">
                                        <div>NIK: {{ $application->maskedNik() }}</div>
                                        <div>KK: {{ $application->maskedKk() }}</div>
                                        <span class="block font-sans text-[11px] italic">Disembunyikan (khusus petugas verifikasi)</span>
                                    </div>
                                @endif
                            </dd>
                        </div>
                        <div class="py-2.5 sm:grid sm:grid-cols-12 sm:gap-3">
                            <dt class="text-xs font-medium text-ink-muted sm:col-span-4">Tempat, Tanggal Lahir</dt>
                            <dd class="mt-0.5 sm:mt-0 text-ink sm:col-span-8">{{ $application->birth_place }}, {{ $application->birth_date?->translatedFormat('d F Y') }}</dd>
                        </div>
                        <div class="py-2.5 sm:grid sm:grid-cols-12 sm:gap-3">
                            <dt class="text-xs font-medium text-ink-muted sm:col-span-4">Jenis Kelamin</dt>
                            <dd class="mt-0.5 sm:mt-0 text-ink sm:col-span-8">{{ $application->gender === 'P' ? 'Perempuan' : 'Laki-laki' }}</dd>
                        </div>
                        <div class="py-2.5 sm:grid sm:grid-cols-12 sm:gap-3">
                            <dt class="text-xs font-medium text-ink-muted sm:col-span-4">Alamat Lengkap</dt>
                            <dd class="mt-0.5 sm:mt-0 text-ink sm:col-span-8">{{ $application->address }}</dd>
                        </div>
                        <div class="py-2.5 sm:grid sm:grid-cols-12 sm:gap-3">
                            <dt class="text-xs font-medium text-ink-muted sm:col-span-4">Keperluan</dt>
                            <dd class="mt-0.5 sm:mt-0 text-ink sm:col-span-8">{{ $application->purpose }}</dd>
                        </div>
                        @if($application->applicant_note)
                            <div class="py-2.5 sm:grid sm:grid-cols-12 sm:gap-3">
                                <dt class="text-xs font-medium text-ink-muted sm:col-span-4">Catatan Pemohon</dt>
                                <dd class="mt-0.5 sm:mt-0 text-ink sm:col-span-8">{{ $application->applicant_note }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>

                {{-- Bagian 2: Keterangan Khusus Jenis Surat --}}
                @if($decodedDynamicFields->isNotEmpty())
                    <div class="p-5">
                        <h2 class="font-heading text-sm font-bold uppercase tracking-wider text-ink pb-3 border-b border-line">
                            Keterangan Khusus &mdash; {{ $application->letterType?->short_name }}
                        </h2>
                        <dl class="divide-y divide-line/70 text-sm">
                            @foreach($decodedDynamicFields as $item)
                                @php
                                    $isRepeater = is_array($item['value']);
                                    $isSensitiveText = ! $isRepeater && ($item['sensitive'] || str_contains((string) $item['key'], 'nik'));
                                    $rawVal = (string) ($item['value'] ?? '');
                                    $maskedVal = strlen($rawVal) >= 8 ? substr($rawVal, 0, 4).str_repeat('*', max(4, strlen($rawVal) - 8)).substr($rawVal, -4) : $rawVal;
                                @endphp
                                <div class="py-2.5 {{ $isRepeater ? 'space-y-2' : 'sm:grid sm:grid-cols-12 sm:gap-3' }}">
                                    <dt class="text-xs font-medium text-ink-muted {{ $isRepeater ? '' : 'sm:col-span-4' }}">{{ $item['label'] }}</dt>
                                    <dd class="mt-0.5 sm:mt-0 text-ink {{ $isRepeater ? '' : 'sm:col-span-8' }}">
                                        @if($isRepeater)
                                            <div class="overflow-x-auto">
                                                <table class="min-w-full border border-line text-xs">
                                                    <thead class="bg-surface-alt text-ink-muted">
                                                        <tr>
                                                            <th class="border border-line px-2.5 py-1.5 text-left font-semibold">Nama</th>
                                                            <th class="border border-line px-2.5 py-1.5 text-left font-semibold">NIK</th>
                                                            <th class="border border-line px-2.5 py-1.5 text-left font-semibold">Hubungan</th>
                                                            <th class="border border-line px-2.5 py-1.5 text-left font-semibold">Alamat</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-line">
                                                        @foreach($item['value'] as $row)
                                                            @php
                                                                $rowNik = (string) ($row['nik'] ?? '');
                                                                $maskedRowNik = strlen($rowNik) >= 8 ? substr($rowNik, 0, 4).str_repeat('*', max(4, strlen($rowNik) - 8)).substr($rowNik, -4) : ($rowNik ?: '-');
                                                            @endphp
                                                            <tr>
                                                                <td class="border border-line px-2.5 py-1.5">{{ $row['nama'] ?? '-' }}</td>
                                                                <td class="border border-line px-2.5 py-1.5 font-mono">
                                                                    @if($canVerify)
                                                                        <span x-show="!showSensitiveId" class="text-ink-muted">{{ $maskedRowNik }}</span>
                                                                        <span x-show="showSensitiveId" x-cloak class="font-semibold">{{ $rowNik !== '' ? $rowNik : '-' }}</span>
                                                                    @else
                                                                        {{ $maskedRowNik }}
                                                                    @endif
                                                                </td>
                                                                <td class="border border-line px-2.5 py-1.5">{{ $row['hubungan'] ?? '-' }}</td>
                                                                <td class="border border-line px-2.5 py-1.5">{{ $row['alamat'] ?? '-' }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @elseif($isSensitiveText && filled($rawVal))
                                            @if($canVerify)
                                                <span class="font-mono text-xs text-ink-muted" x-show="!showSensitiveId">{{ $maskedVal }}</span>
                                                <span class="font-mono text-xs font-semibold text-ink" x-show="showSensitiveId" x-cloak>{{ $rawVal }}</span>
                                            @else
                                                <span class="font-mono text-xs text-ink-muted">{{ $maskedVal }}</span>
                                            @endif
                                        @else
                                            {{ filled($item['value']) ? $item['value'] : '-' }}
                                        @endif
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endif

                {{-- Bagian 3: Berkas Persyaratan (pratinjau dimuat saat diklik agar halaman tetap ringan) --}}
                @php
                    $imageGallery = $application->documents
                        ->filter(fn ($d) => str_starts_with(strtolower((string) ($d->mediaAsset?->mime_type ?? '')), 'image/'))
                        ->values()
                        ->map(fn ($d) => [
                            'id' => $d->id,
                            'title' => $d->document_label,
                            'preview' => route('admin.surat.dokumen.preview', [$application, $d]),
                            'download' => route('admin.surat.dokumen.download', [$application, $d]),
                        ]);
                @endphp
                <div class="p-5 space-y-3"
                     x-data="{
                         gallery: @js($imageGallery),
                         activeIdx: null,
                         imgLoading: false,
                         openGallery(docId) {
                             const idx = this.gallery.findIndex((item) => item.id === docId);
                             if (idx !== -1) {
                                 this.imgLoading = true;
                                 this.activeIdx = idx;
                             }
                         },
                         prevImage() {
                             if (this.activeIdx !== null && this.activeIdx > 0) {
                                 this.imgLoading = true;
                                 this.activeIdx--;
                             }
                         },
                         nextImage() {
                             if (this.activeIdx !== null && this.activeIdx < this.gallery.length - 1) {
                                 this.imgLoading = true;
                                 this.activeIdx++;
                             }
                         },
                         currentItem() {
                             return this.activeIdx !== null ? this.gallery[this.activeIdx] : null;
                         }
                     }"
                     @keydown.escape.window="activeIdx = null"
                     @keydown.arrow-left.window="if (activeIdx !== null) prevImage()"
                     @keydown.arrow-right.window="if (activeIdx !== null) nextImage()">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-line">
                        <div>
                            <h2 class="font-heading text-sm font-bold uppercase tracking-wider text-ink">Berkas Persyaratan</h2>
                            <p class="text-[11px] text-ink-muted">Klik <strong>Lihat</strong> untuk memeriksa berkas langsung di layar tanpa mengunduh.</p>
                        </div>
                        @if($docsTotal > 0)
                            <span class="text-xs font-medium text-ink-muted tabular-nums">{{ $docsValid }}/{{ $docsTotal }} berkas sah</span>
                        @endif
                    </div>

                    @forelse($application->documents as $doc)
                        @php
                            $asset = $doc->mediaAsset;
                            $mime = strtolower((string) ($asset?->mime_type ?? ''));
                            $isImage = str_starts_with($mime, 'image/');
                            $previewUrl = route('admin.surat.dokumen.preview', [$application, $doc]);
                            $downloadUrl = route('admin.surat.dokumen.download', [$application, $doc]);
                        @endphp
                        <div class="py-2.5 border-b border-line/70 last:border-b-0 last:pb-0 space-y-2" x-data="{ openInvalid: false }">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold text-ink">{{ $doc->document_label }}</span>
                                        <x-ui.badge :tone="$doc->verification_status->badgeTone()">
                                            {{ $doc->verification_status->label() }}
                                        </x-ui.badge>
                                    </div>
                                    <p class="text-xs text-ink-muted">{{ $asset?->original_name }} ({{ $asset?->humanSize() }})</p>
                                    @if($doc->reviewer_note)
                                        <p class="mt-0.5 text-xs text-semantic-danger-text">Catatan: {{ $doc->reviewer_note }}</p>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                    @if($isImage)
                                        <button type="button"
                                                @click="openGallery({{ $doc->id }})"
                                                data-preview-url="{{ $previewUrl }}"
                                                aria-label="Lihat {{ $doc->document_label }}"
                                                class="inline-flex min-h-[34px] items-center gap-1.5 rounded border border-brand-forest bg-white px-2.5 text-xs font-semibold text-brand-forest hover:bg-brand-mist">
                                            <x-ui.icon name="eye" class="w-3.5 h-3.5" />
                                            <span>Lihat</span>
                                        </button>
                                    @else
                                        <a href="{{ $previewUrl }}" target="_blank" rel="noopener"
                                           aria-label="Lihat PDF {{ $doc->document_label }}"
                                           class="inline-flex min-h-[34px] items-center gap-1.5 rounded border border-brand-forest bg-white px-2.5 text-xs font-semibold text-brand-forest hover:bg-brand-mist">
                                            <x-ui.icon name="eye" class="w-3.5 h-3.5" />
                                            <span>Lihat PDF</span>
                                        </a>
                                    @endif

                                    <x-ui.button :href="$downloadUrl" variant="neutral" size="sm" :aria-label="'Unduh '.$doc->document_label">
                                        <x-ui.icon name="download" class="w-3.5 h-3.5" />
                                        <span>Unduh</span>
                                    </x-ui.button>

                                    @if($isPendingDecision && $canVerify)
                                        @if($doc->verification_status !== \App\Enums\LetterDocumentStatus::Valid)
                                            <form action="{{ route('admin.surat.dokumen.verify', [$application, $doc]) }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="verification_status" value="valid">
                                                <x-ui.button type="submit" variant="secondary" size="sm">Tandai Sah</x-ui.button>
                                            </form>
                                        @endif
                                        <button type="button"
                                                @click="openInvalid = !openInvalid"
                                                class="inline-flex min-h-[34px] items-center rounded border border-semantic-danger-border bg-white px-2.5 text-xs font-medium text-semantic-danger-text hover:bg-semantic-danger-bg">
                                            Perlu Diganti
                                        </button>
                                    @endif
                                </div>
                            </div>

                            @if($isPendingDecision && $canVerify)
                                <form x-show="openInvalid" x-cloak action="{{ route('admin.surat.dokumen.verify', [$application, $doc]) }}" method="POST"
                                      class="flex flex-col gap-2 pt-1 sm:flex-row">
                                    @csrf
                                    <input type="hidden" name="verification_status" value="invalid">
                                    <input type="text" name="reviewer_note" value="{{ $doc->reviewer_note }}" required maxlength="300"
                                           placeholder="Alasan berkas perlu diganti (contoh: foto buram / terpotong)..."
                                           class="min-h-[36px] flex-1 rounded border border-line-strong bg-white px-3 text-xs text-ink">
                                    <button type="submit" class="min-h-[36px] rounded bg-semantic-danger-text px-3 text-xs font-semibold text-white hover:opacity-90">
                                        Simpan
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-ink-muted">Tidak ada berkas lampiran terunggah.</p>
                    @endforelse

                    {{-- Lightbox On-Demand (hanya memuat 1 gambar saat diklik) --}}
                    <div x-show="currentItem()" x-cloak
                         x-bind:aria-hidden="currentItem() ? 'false' : 'true'"
                         @click.self="activeIdx = null"
                         class="fixed inset-0 z-50 flex items-center justify-center bg-[#081D2E]/80 p-4"
                         role="dialog" aria-modal="true" aria-label="Pratinjau berkas persyaratan">
                        <div class="w-full max-w-4xl rounded-lg border border-line bg-white shadow-xl overflow-hidden">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
                                <div class="flex items-center gap-2 min-w-0">
                                    <p class="font-heading text-sm font-bold text-ink truncate" x-text="currentItem()?.title"></p>
                                    <span class="text-xs text-ink-muted tabular-nums"
                                          x-show="gallery.length > 1"
                                          x-text="'(' + (activeIdx + 1) + ' / ' + gallery.length + ')'"></span>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button type="button" @click="prevImage()" x-show="gallery.length > 1" :disabled="activeIdx <= 0"
                                            class="inline-flex min-h-[34px] items-center rounded border border-line px-2.5 text-xs font-semibold text-ink hover:bg-surface-alt disabled:opacity-40">
                                        &larr; Sebelumnya
                                    </button>
                                    <button type="button" @click="nextImage()" x-show="gallery.length > 1" :disabled="activeIdx >= gallery.length - 1"
                                            class="inline-flex min-h-[34px] items-center rounded border border-line px-2.5 text-xs font-semibold text-ink hover:bg-surface-alt disabled:opacity-40">
                                        Berikutnya &rarr;
                                    </button>
                                    <a :href="currentItem()?.preview" target="_blank" rel="noopener"
                                       class="inline-flex min-h-[34px] items-center gap-1 rounded border border-line px-2.5 text-xs font-semibold text-ink hover:bg-surface-alt">
                                        <x-ui.icon name="external-link" class="w-3.5 h-3.5" />
                                        <span>Tab Baru</span>
                                    </a>
                                    <a :href="currentItem()?.download"
                                       class="inline-flex min-h-[34px] items-center gap-1 rounded border border-line px-2.5 text-xs font-semibold text-ink hover:bg-surface-alt">
                                        <x-ui.icon name="download" class="w-3.5 h-3.5" />
                                        <span>Unduh</span>
                                    </a>
                                    <button type="button" @click="activeIdx = null"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded border border-line text-ink hover:bg-surface-alt"
                                            aria-label="Tutup pratinjau">
                                        <x-ui.icon name="x" class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                            <div class="relative flex min-h-[320px] max-h-[82vh] items-center justify-center overflow-auto bg-surface-alt p-4">
                                <span x-show="imgLoading" class="absolute top-3 right-3 rounded bg-white/90 px-2.5 py-1 text-xs font-medium text-ink-muted shadow-xs">Memuat berkas...</span>
                                <img :src="currentItem()?.preview"
                                     :alt="currentItem()?.title || 'Pratinjau berkas'"
                                     x-on:load="imgLoading = false"
                                     x-on:error="imgLoading = false"
                                     class="max-h-[76vh] w-auto max-w-full rounded bg-white object-contain">
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- Panel Tindakan (kolom kanan sticky, langsung sesuai status saat ini) --}}
        <div class="lg:col-span-5 lg:sticky lg:top-[76px] space-y-4">
            {{-- STATUS: PERLU PERBAIKAN --}}
            @if($isRevisionRequested)
                <section class="rounded-lg border border-line bg-white p-5 space-y-4" x-data="{ openReject: false }">
                    <div class="border-b border-line pb-3">
                        <h2 class="font-heading text-sm font-bold uppercase tracking-wider text-ink">Tindakan Perbaikan</h2>
                        <p class="mt-1 text-xs text-ink-muted">Menunggu warga melengkapi kekurangan berkas.</p>
                    </div>

                    <div class="rounded border border-semantic-warning-border bg-semantic-warning-bg/50 p-3 text-xs text-ink">
                        <span class="font-semibold text-semantic-warning-text">Catatan diminta:</span>
                        {{ $application->admin_note ?: '-' }}
                    </div>

                    <div class="space-y-2.5">
                        @if($waUrl)
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                               class="flex min-h-[42px] w-full items-center justify-center gap-2 rounded-md bg-brand-green px-4 text-xs font-semibold text-white hover:opacity-95">
                                <x-ui.icon name="message-square" class="w-4 h-4" />
                                <span>Kirim Info Perbaikan via WhatsApp</span>
                            </a>
                        @endif

                        @if($canVerify)
                            <form action="{{ route('admin.surat.process', $application) }}" method="POST" class="space-y-1.5">
                                @csrf
                                <button type="submit" name="action" value="mark_reviewed"
                                        class="min-h-[40px] w-full rounded-md border border-brand-forest bg-white px-4 text-xs font-semibold text-brand-forest hover:bg-brand-mist">
                                    Tandai Perbaikan Diterima
                                </button>
                                <p class="text-[11px] text-ink-muted">Lanjutkan ke tahap Keputusan setelah berkas dari warga lengkap.</p>
                            </form>
                        @endif

                        <form action="{{ route('admin.surat.notify-wa', $application) }}" method="POST" class="text-center">
                            @csrf
                            <button type="submit" class="text-xs font-medium text-ink-muted hover:text-ink hover:underline">
                                Catat / Kirim Ulang Notifikasi WA
                            </button>
                        </form>
                    </div>

                    @if($canApprove)
                        <div class="border-t border-line pt-3">
                            <button type="button"
                                    @click="openReject = !openReject"
                                    class="flex w-full items-center justify-between text-xs font-medium text-semantic-danger-text hover:underline">
                                <span>Batalkan atau tolak pengajuan</span>
                                <x-ui.icon name="chevron-down" class="w-4 h-4 transition-transform" x-bind:class="openReject ? 'rotate-180' : ''" />
                            </button>
                            <form x-show="openReject" x-cloak action="{{ route('admin.surat.process', $application) }}" method="POST" class="mt-3 space-y-2.5">
                                @csrf
                                <textarea name="rejection_reason" rows="2" required minlength="5"
                                          placeholder="Tulis alasan penolakan yang jelas untuk warga..."
                                          class="w-full rounded border border-semantic-danger-border px-3 py-2 text-xs text-ink">{{ old('rejection_reason') }}</textarea>
                                <button type="submit" name="action" value="reject"
                                        class="min-h-[38px] w-full rounded-md bg-semantic-danger-text px-3 text-xs font-semibold text-white hover:opacity-90">
                                    Tolak Pengajuan
                                </button>
                            </form>
                        </div>
                    @endif
                </section>

            {{-- STATUS: MENUNGGU KEPUTUSAN (SUBMITTED / UNDER REVIEW) --}}
            @elseif($isSubmitted || $isUnderReview)
                <section class="rounded-lg border border-line bg-white p-5 space-y-4"
                         x-data="{ decisionTab: '{{ $defaultDecisionTab }}' }">
                    <div class="border-b border-line pb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="font-heading text-sm font-bold uppercase tracking-wider text-ink">Tindakan &amp; Keputusan</h2>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                {{ $isUnderReview ? 'Berkas lengkap. Pilih keputusan surat.' : 'Periksa berkas di sebelah kiri lalu pilih tindakan.' }}
                            </p>
                        </div>
                        @if($isSubmitted && $canVerify)
                            <form action="{{ route('admin.surat.process', $application) }}" method="POST">
                                @csrf
                                <button type="submit" name="action" value="mark_reviewed"
                                        class="text-xs font-semibold text-brand-forest hover:underline">
                                    Tandai Berkas Lengkap &rarr;
                                </button>
                            </form>
                        @endif
                    </div>

                    @if($canApprove)
                        <div class="grid grid-cols-3 gap-1.5 rounded-md bg-surface-alt p-1" role="tablist" aria-label="Pilihan keputusan">
                            <button type="button"
                                    @click="decisionTab = 'approve'"
                                    :class="decisionTab === 'approve' ? 'bg-white text-brand-forest shadow-xs font-bold' : 'text-ink-muted hover:text-ink font-medium'"
                                    class="min-h-[36px] rounded text-xs transition-colors">
                                Setujui
                            </button>
                            <button type="button"
                                    @click="decisionTab = 'revision'"
                                    :class="decisionTab === 'revision' ? 'bg-white text-semantic-warning-text shadow-xs font-bold' : 'text-ink-muted hover:text-ink font-medium'"
                                    class="min-h-[36px] rounded text-xs transition-colors">
                                Minta Perbaikan
                            </button>
                            <button type="button"
                                    @click="decisionTab = 'reject'"
                                    :class="decisionTab === 'reject' ? 'bg-white text-semantic-danger-text shadow-xs font-bold' : 'text-ink-muted hover:text-ink font-medium'"
                                    class="min-h-[36px] rounded text-xs transition-colors">
                                Tolak
                            </button>
                        </div>

                        {{-- Tab 1: Setujui --}}
                        <form x-show="decisionTab === 'approve'" action="{{ route('admin.surat.process', $application) }}" method="POST" class="space-y-3.5">
                            @csrf
                            <div>
                                <label for="official_letter_number" class="mb-1 block text-xs font-semibold text-ink">Nomor Surat Resmi</label>
                                <input id="official_letter_number" type="text" name="official_letter_number"
                                       value="{{ old('official_letter_number', $application->official_letter_number ?? $suggestedNumber) }}"
                                       class="min-h-[40px] w-full rounded border border-line-strong px-3 text-sm text-ink">
                            </div>

                            <div>
                                <label for="issued_date" class="mb-1 block text-xs font-semibold text-ink">Tanggal Penerbitan</label>
                                <input id="issued_date" type="date" name="issued_date"
                                       value="{{ old('issued_date', $defaultIssuedDate) }}"
                                       class="min-h-[40px] w-full rounded border border-line-strong px-3 text-sm text-ink">
                            </div>

                            <div>
                                <label for="approve_note" class="mb-1 block text-xs font-semibold text-ink">Catatan Pengambilan untuk Warga (Opsional)</label>
                                <textarea id="approve_note" name="admin_note" rows="2"
                                          placeholder="Contoh: Ambil surat di loket kantor desa pukul 08.00-15.00 WIB dengan KTP asli."
                                          class="w-full rounded border border-line-strong px-3 py-2 text-xs text-ink">{{ old('admin_note', $application->admin_note) }}</textarea>
                            </div>

                            @if(! empty($placeholderWarnings))
                                <p class="text-[11px] leading-relaxed text-semantic-warning-text">
                                    Catatan cetak: {{ $placeholderWarnings[0] }}
                                    @if($adminUser?->can('officials.manage'))
                                        <a href="{{ route('admin.perangkat.index') }}" class="font-semibold underline">Perbarui perangkat</a>
                                    @endif
                                </p>
                            @endif

                            <button type="submit" name="action" value="approve"
                                    class="min-h-[42px] w-full rounded-md bg-brand-forest px-4 text-xs font-semibold text-white hover:opacity-95">
                                Setujui &amp; Terbitkan Surat
                            </button>
                        </form>

                        {{-- Tab 2: Minta Perbaikan --}}
                        <form x-show="decisionTab === 'revision'" x-cloak action="{{ route('admin.surat.process', $application) }}" method="POST" class="space-y-3">
                            @csrf
                            <div>
                                <label for="revision_note" class="mb-1 block text-xs font-semibold text-ink">Kekurangan yang Harus Dilengkapi Warga <span class="text-semantic-danger-text">*</span></label>
                                <textarea id="revision_note" name="revision_note" rows="3" required minlength="5"
                                          placeholder="Contoh: Foto KK kurang jelas dan perlu melampirkan surat pengantar RT."
                                          class="w-full rounded border border-line-strong px-3 py-2 text-xs text-ink">{{ old('revision_note') }}</textarea>
                            </div>
                            <button type="submit" name="action" value="request_revision"
                                    class="min-h-[40px] w-full rounded-md border border-semantic-warning-border bg-semantic-warning-bg px-4 text-xs font-semibold text-semantic-warning-text hover:opacity-90">
                                Kembalikan untuk Perbaikan
                            </button>
                        </form>

                        {{-- Tab 3: Tolak --}}
                        <form x-show="decisionTab === 'reject'" x-cloak action="{{ route('admin.surat.process', $application) }}" method="POST" class="space-y-3">
                            @csrf
                            <div>
                                <label for="rejection_reason" class="mb-1 block text-xs font-semibold text-semantic-danger-text">
                                    Alasan Penolakan untuk Warga <span class="text-semantic-danger-text">*</span>
                                </label>
                                <textarea id="rejection_reason" name="rejection_reason" rows="3" required minlength="5"
                                          placeholder="Tulis alasan yang jelas dan mudah dipahami warga..."
                                          class="w-full rounded border border-semantic-danger-border px-3 py-2 text-xs text-ink">{{ old('rejection_reason', $application->rejection_reason) }}</textarea>
                                <p class="mt-1 text-[11px] text-ink-muted">Penolakan bersifat final untuk pengajuan ini.</p>
                            </div>
                            <button type="submit" name="action" value="reject"
                                    class="min-h-[40px] w-full rounded-md bg-semantic-danger-text px-4 text-xs font-semibold text-white hover:opacity-90">
                                Tolak Pengajuan
                            </button>
                        </form>
                    @elseif($canVerify)
                        <form action="{{ route('admin.surat.process', $application) }}" method="POST" class="space-y-3">
                            @csrf
                            <div>
                                <label for="verify_revision_note" class="mb-1 block text-xs font-semibold text-ink">Minta Perbaikan Berkas ke Warga</label>
                                <textarea id="verify_revision_note" name="revision_note" rows="3" required minlength="5"
                                          placeholder="Jelaskan berkas atau data yang perlu dilengkapi pemohon..."
                                          class="w-full rounded border border-line-strong px-3 py-2 text-xs text-ink">{{ old('revision_note') }}</textarea>
                            </div>
                            <button type="submit" name="action" value="request_revision"
                                    class="min-h-[40px] w-full rounded-md border border-semantic-warning-border bg-semantic-warning-bg px-4 text-xs font-semibold text-semantic-warning-text">
                                Kembalikan untuk Perbaikan
                            </button>
                        </form>
                    @endif
                </section>

            {{-- STATUS: DISETUJUI (SIAP DIAMBIL) --}}
            @elseif($isApprovedReady)
                <section class="rounded-lg border border-line bg-white p-5 space-y-4">
                    <div class="border-b border-line pb-3">
                        <h2 class="font-heading text-sm font-bold uppercase tracking-wider text-ink">Kirim Kabar &amp; Cetak</h2>
                        <p class="mt-0.5 text-xs text-ink-muted">Surat sudah disetujui dan siap diserahkan ke warga.</p>
                    </div>

                    <dl class="grid grid-cols-2 gap-3 rounded border border-line bg-surface-alt px-3 py-2.5 text-xs">
                        <div>
                            <dt class="text-ink-muted">Nomor Surat</dt>
                            <dd class="font-mono font-bold text-ink">{{ $application->official_letter_number ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">Tanggal Terbit</dt>
                            <dd class="font-semibold text-ink">{{ $application->approved_at?->translatedFormat('d F Y') ?? '-' }}</dd>
                        </div>
                    </dl>

                    <div class="space-y-2">
                        <div class="flex flex-wrap gap-2">
                            @if($waUrl)
                                <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                                   class="inline-flex min-h-[40px] flex-1 items-center justify-center gap-2 rounded-md bg-brand-green px-3 text-xs font-semibold text-white hover:opacity-95">
                                    <x-ui.icon name="message-square" class="w-4 h-4" />
                                    <span>Kirim Pemberitahuan WhatsApp</span>
                                </a>
                            @endif
                            <a href="{{ route('admin.surat.cetak', $application) }}" target="_blank" rel="noopener"
                               class="inline-flex min-h-[40px] items-center justify-center gap-2 rounded-md border border-brand-forest bg-white px-3.5 text-xs font-semibold text-brand-forest hover:bg-surface-alt">
                                <x-ui.icon name="file-text" class="w-4 h-4" />
                                <span>Cetak (A4)</span>
                            </a>
                        </div>

                        <div class="rounded border border-line bg-surface-alt/60 px-3 py-2 text-xs" x-data="{ showWaText: false }">
                            <button type="button"
                                    @click="showWaText = !showWaText"
                                    class="flex w-full items-center justify-between font-medium text-ink-muted hover:text-ink">
                                <span>Lihat teks pesan WhatsApp</span>
                                <x-ui.icon name="chevron-down" class="w-4 h-4 transition-transform" x-bind:class="showWaText ? 'rotate-180' : ''" />
                            </button>
                            <div x-show="showWaText" x-cloak class="mt-2 border-t border-line pt-2 space-y-2">
                                <pre class="whitespace-pre-wrap font-sans text-xs text-ink">{{ $waMessage }}</pre>
                                <form action="{{ route('admin.surat.notify-wa', $application) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-xs font-semibold text-brand-forest hover:underline">
                                        Catat / Kirim Ulang Notifikasi
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    @if(! empty($placeholderWarnings))
                        <p class="text-[11px] leading-relaxed text-semantic-warning-text">
                            Catatan cetak: {{ $placeholderWarnings[0] }}
                        </p>
                    @endif

                    @if($canApprove)
                        <form action="{{ route('admin.surat.process', $application) }}" method="POST" class="border-t border-line pt-4 space-y-2.5">
                            @csrf
                            <label for="complete_note" class="block text-xs font-semibold text-ink">Serah Terima Surat</label>
                            <input id="complete_note" type="text" name="admin_note"
                                   placeholder="Catatan penyerahan (opsional), mis. diambil pemohon"
                                   class="min-h-[38px] w-full rounded border border-line-strong px-3 text-xs text-ink">
                            <button type="submit" name="action" value="complete"
                                    class="min-h-[40px] w-full rounded-md bg-brand-forest px-4 text-xs font-semibold text-white hover:opacity-95">
                                Tandai Selesai (Sudah Diambil)
                            </button>
                        </form>
                    @endif

                    @if(! empty($nextPendingApplication))
                        <div class="border-t border-line pt-3 text-right">
                            <a href="{{ route('admin.surat.show', $nextPendingApplication) }}" class="text-xs font-semibold text-brand-forest hover:underline">
                                Antrean Berikutnya ({{ $nextPendingApplication->registration_number }}) &rarr;
                            </a>
                        </div>
                    @endif
                </section>

            {{-- STATUS: DITOLAK (FINAL) --}}
            @elseif($isRejected)
                <section class="rounded-lg border border-line bg-white p-5 space-y-4">
                    <div class="border-b border-line pb-3">
                        <h2 class="font-heading text-sm font-bold uppercase tracking-wider text-ink">Pengajuan Ditolak</h2>
                        <p class="mt-0.5 text-xs text-ink-muted">Keputusan bersifat final.</p>
                    </div>

                    <div class="rounded border border-semantic-danger-border bg-semantic-danger-bg/40 p-3 text-xs text-ink">
                        <span class="font-semibold text-semantic-danger-text">Alasan penolakan:</span>
                        {{ $application->rejection_reason }}
                    </div>

                    <div class="space-y-2">
                        @if($waUrl)
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                               class="flex min-h-[40px] w-full items-center justify-center gap-2 rounded-md bg-brand-green px-4 text-xs font-semibold text-white hover:opacity-95">
                                <x-ui.icon name="message-square" class="w-4 h-4" />
                                <span>Kirim Info Penolakan (WhatsApp)</span>
                            </a>
                        @endif
                        <form action="{{ route('admin.surat.notify-wa', $application) }}" method="POST" class="text-center">
                            @csrf
                            <button type="submit" class="text-xs font-medium text-ink-muted hover:text-ink hover:underline">
                                Catat / Kirim Ulang Notifikasi
                            </button>
                        </form>
                    </div>

                    @if(! empty($nextPendingApplication))
                        <div class="border-t border-line pt-3 text-right">
                            <a href="{{ route('admin.surat.show', $nextPendingApplication) }}" class="text-xs font-semibold text-brand-forest hover:underline">
                                Antrean Berikutnya ({{ $nextPendingApplication->registration_number }}) &rarr;
                            </a>
                        </div>
                    @endif
                </section>

            {{-- STATUS: SELESAI (FINAL) --}}
            @elseif($isCompleted)
                <section class="rounded-lg border border-line bg-white p-5 space-y-4">
                    <div class="border-b border-line pb-3">
                        <h2 class="font-heading text-sm font-bold uppercase tracking-wider text-ink">Arsip Selesai</h2>
                        <p class="mt-0.5 text-xs text-ink-muted">Surat telah diterbitkan dan diserahkan kepada pemohon.</p>
                    </div>

                    <dl class="grid grid-cols-2 gap-3 text-xs">
                        <div>
                            <dt class="text-ink-muted">Nomor Surat</dt>
                            <dd class="font-mono font-bold text-ink">{{ $application->official_letter_number ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">Disetujui Oleh</dt>
                            <dd class="font-semibold text-ink">{{ $application->approver?->name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">Tanggal Terbit</dt>
                            <dd class="text-ink">{{ $application->approved_at?->translatedFormat('d F Y') ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">Diserahkan</dt>
                            <dd class="text-ink">{{ $application->completed_at?->translatedFormat('d F Y, H:i') ?? '-' }}</dd>
                        </div>
                    </dl>

                    <a href="{{ route('admin.surat.cetak', $application) }}" target="_blank" rel="noopener"
                       class="flex min-h-[40px] w-full items-center justify-center gap-2 rounded-md border border-brand-forest bg-white px-4 text-xs font-semibold text-brand-forest hover:bg-surface-alt">
                        <x-ui.icon name="file-text" class="w-4 h-4" />
                        <span>Cetak Ulang Surat (A4)</span>
                    </a>

                    @if(! empty($nextPendingApplication))
                        <div class="border-t border-line pt-3 text-right">
                            <a href="{{ route('admin.surat.show', $nextPendingApplication) }}" class="text-xs font-semibold text-brand-forest hover:underline">
                                Antrean Berikutnya ({{ $nextPendingApplication->registration_number }}) &rarr;
                            </a>
                        </div>
                    @endif
                </section>
            @endif

            {{-- Riwayat Perubahan Status --}}
            <section class="rounded-lg border border-line bg-white px-5 py-3.5"
                     x-data="{ openHistory: {{ $isCompleted || $isRejected ? 'true' : 'false' }} }">
                <button type="button"
                        @click="openHistory = !openHistory"
                        class="flex w-full items-center justify-between text-xs font-bold uppercase tracking-wider text-ink-muted hover:text-ink">
                    <span>Riwayat Progres ({{ $application->histories->count() }})</span>
                    <x-ui.icon name="chevron-down" class="w-4 h-4 transition-transform" x-bind:class="openHistory ? 'rotate-180' : ''" />
                </button>
                <ol x-show="openHistory" x-cloak class="mt-3 space-y-2.5 border-t border-line pt-3">
                    @foreach($application->histories as $history)
                        <li class="border-l-2 border-brand-green pl-3 text-xs">
                            <p class="font-semibold text-ink">
                                {{ \App\Enums\LetterApplicationStatus::tryFrom($history->to_status)?->label() ?? $history->to_status }}
                                <span class="font-normal text-ink-muted">&middot; {{ $history->actor_name }}</span>
                            </p>
                            <p class="text-[11px] text-ink-muted tabular-nums">{{ $history->created_at?->translatedFormat('d M Y H:i') }}</p>
                            @if($history->note)
                                <p class="mt-0.5 text-ink">{{ $history->note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>
</div>
@endsection
