@extends('layouts.public')

@section('title', $work->title.' | Realisasi Pembangunan Desa')
@section('meta_description', 'Detail progres fisik, serapan anggaran, pelaksana TPK, dan dokumentasi lapangan '.$work->title.'.')

@section('content')
<div class="bg-surface-alt border-b border-line py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[
            ['label' => 'Pembangunan & Transparansi', 'url' => route('pembangunan.index')],
            ['label' => 'Realisasi Pembangunan', 'url' => route('pembangunan.realisasi')],
            ['label' => \Illuminate\Support\Str::limit($work->title, 50)],
        ]" />

        <div class="mt-3 flex flex-wrap items-center gap-2.5 text-xs">
            <x-ui.badge :tone="$work->work_status->badgeTone()">{{ $work->work_status->label() }}</x-ui.badge>
            <span class="rounded bg-brand-mist px-2.5 py-1 font-semibold text-brand-forest">{{ $work->sector }}</span>
            <span class="font-semibold text-ink-muted tabular-nums">Tahun Anggaran {{ $work->fiscal_year }}</span>
        </div>

        <h1 class="mt-3 font-heading text-2xl sm:text-[32px] font-bold leading-tight text-ink">{{ $work->title }}</h1>
        <p class="mt-2 text-sm text-ink-muted">
            {{ $work->administrativeUnit?->unit_name ? $work->administrativeUnit->unit_name.' • ' : '' }}{{ $work->location_note }}
        </p>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-8">
    {{-- 4 KPI Ringkasan Proyek --}}
    <section class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div class="rounded-lg border border-line bg-white p-4 sm:p-5">
            <p class="text-xs font-medium text-ink-muted">Pagu Anggaran</p>
            <p class="mt-1.5 font-heading text-xl sm:text-2xl font-bold text-ink tabular-nums">{{ \App\Models\BudgetReport::formatCompactIdr($work->budget_amount) }}</p>
            <p class="mt-1 text-xs text-ink-muted tabular-nums">{{ \App\Models\BudgetReport::formatFullIdr($work->budget_amount) }}</p>
        </div>
        <div class="rounded-lg border border-line bg-white p-4 sm:p-5">
            <p class="text-xs font-medium text-ink-muted">Realisasi Anggaran</p>
            <p class="mt-1.5 font-heading text-xl sm:text-2xl font-bold text-ink tabular-nums">{{ \App\Models\BudgetReport::formatCompactIdr($work->realized_amount) }}</p>
            <p class="mt-1 text-xs text-brand-green font-medium tabular-nums">{{ number_format($work->budgetRealizationPct(), 1, ',', '.') }}% terserap</p>
        </div>
        <div class="rounded-lg border border-line bg-white p-4 sm:p-5">
            <p class="text-xs font-medium text-ink-muted">Progres Fisik</p>
            <p class="mt-1.5 font-heading text-xl sm:text-2xl font-bold text-brand-forest tabular-nums">{{ $work->physical_progress_pct }}%</p>
            <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-surface-alt">
                <div class="h-full rounded-full bg-brand-forest" style="width: {{ min(100, $work->physical_progress_pct) }}%"></div>
            </div>
        </div>
        <div class="rounded-lg border border-line bg-white p-4 sm:p-5">
            <p class="text-xs font-medium text-ink-muted">Sumber Dana</p>
            <p class="mt-1.5 font-heading text-base sm:text-lg font-bold text-ink">{{ $work->funding_source }}</p>
            @if($work->budgetReport && \App\Models\SiteSetting::isEnabled('module_apbdes_enabled', false))
                <a href="{{ route('pembangunan.anggaran', ['tahun' => $work->budgetReport->fiscal_year]) }}" class="mt-1 inline-block text-xs font-semibold text-brand-green hover:underline">
                    Lihat APBDes TA {{ $work->budgetReport->fiscal_year }} &rarr;
                </a>
            @endif
        </div>
    </section>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
        {{-- Kiri: Dokumentasi Sebelum/Sesudah, Deskripsi, & Timeline --}}
        <div class="lg:col-span-8 space-y-8">
            @if($work->beforeMedia || $work->afterMedia)
                <section class="rounded-lg border border-line bg-white p-5 sm:p-6">
                    <h2 class="font-heading text-lg font-bold text-ink">Dokumentasi Lapangan</h2>
                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @if($work->beforeMedia?->publicUrl())
                            <figure class="overflow-hidden rounded-lg border border-line bg-surface-alt">
                                <div class="aspect-[16/10] w-full overflow-hidden">
                                    <img src="{{ $work->beforeMedia->publicUrl() }}" alt="Kondisi awal {{ $work->title }}" class="h-full w-full object-cover">
                                </div>
                                <figcaption class="border-t border-line bg-white px-3.5 py-2 text-xs font-medium text-ink-muted">
                                    Kondisi Awal / Pelaksanaan
                                </figcaption>
                            </figure>
                        @endif
                        @if($work->afterMedia?->publicUrl())
                            <figure class="overflow-hidden rounded-lg border border-line bg-surface-alt">
                                <div class="aspect-[16/10] w-full overflow-hidden">
                                    <img src="{{ $work->afterMedia->publicUrl() }}" alt="Hasil progres {{ $work->title }}" class="h-full w-full object-cover">
                                </div>
                                <figcaption class="border-t border-line bg-white px-3.5 py-2 text-xs font-medium text-brand-forest">
                                    Progres Terkini / Hasil Kegiatan
                                </figcaption>
                            </figure>
                        @endif
                    </div>
                </section>
            @endif

            @if($work->description)
                <section class="rounded-lg border border-line bg-white p-5 sm:p-6">
                    <h2 class="font-heading text-lg font-bold text-ink">Uraian Kegiatan &amp; Sasaran</h2>
                    <div class="mt-3 editorial-prose">
                        {!! $work->description !!}
                    </div>
                </section>
            @endif

            <section class="rounded-lg border border-line bg-white p-5 sm:p-6">
                <h2 class="font-heading text-lg font-bold text-ink">Riwayat Progres Lapangan</h2>
                @if($work->updates->isNotEmpty())
                    <ol class="mt-5 relative border-l border-line-strong ml-3 space-y-6">
                        @foreach($work->updates as $upd)
                            <li class="pl-6 relative">
                                <span class="absolute -left-[7px] top-1.5 h-3.5 w-3.5 rounded-full border-2 border-white bg-brand-forest" aria-hidden="true"></span>
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="rounded bg-brand-mist px-2 py-0.5 font-bold text-brand-forest tabular-nums">{{ $upd->report_date->translatedFormat('d M Y') }}</span>
                                    <span class="font-semibold text-ink tabular-nums">Capaian {{ $upd->progress_pct }}%</span>
                                    <span class="text-ink-muted tabular-nums">&bull; Serapan {{ \App\Models\BudgetReport::formatCompactIdr($upd->spent_amount) }}</span>
                                </div>
                                <p class="mt-1.5 text-sm text-ink leading-relaxed">{{ $upd->summary }}</p>
                                @if($upd->photoMedia?->publicUrl())
                                    <div class="mt-3 max-w-sm overflow-hidden rounded-md border border-line">
                                        <img src="{{ $upd->photoMedia->publicUrl() }}" alt="Dokumentasi {{ $upd->report_date->format('d/m/Y') }}" class="w-full h-44 object-cover" loading="lazy">
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="mt-3 text-sm text-ink-muted">Belum ada catatan perkembangan berkala yang ditambahkan.</p>
                @endif
            </section>
        </div>

        {{-- Kanan: Metadata Pelaksanaan --}}
        <aside class="lg:col-span-4 space-y-6">
            <div class="rounded-lg border border-line bg-white p-5 sm:p-6">
                <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-3">Informasi Pelaksanaan</h2>
                <dl class="mt-4 divide-y divide-line text-sm">
                    <div class="py-2.5 flex justify-between gap-3">
                        <dt class="text-ink-muted">Pelaksana (TPK)</dt>
                        <dd class="font-semibold text-ink text-right">{{ $work->executor_name }}</dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-3">
                        <dt class="text-ink-muted">Wilayah Dusun</dt>
                        <dd class="font-medium text-ink text-right">{{ $work->administrativeUnit?->unit_name ?? 'Lintas Dusun' }}</dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-3">
                        <dt class="text-ink-muted">Tanggal Mulai</dt>
                        <dd class="font-medium text-ink text-right tabular-nums">{{ $work->start_date?->translatedFormat('d M Y') ?? 'Belum ditentukan' }}</dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-3">
                        <dt class="text-ink-muted">Target Selesai</dt>
                        <dd class="font-medium text-ink text-right tabular-nums">{{ $work->target_end_date?->translatedFormat('d M Y') ?? 'Belum ditentukan' }}</dd>
                    </div>
                    @if($work->completed_date)
                        <div class="py-2.5 flex justify-between gap-3">
                            <dt class="text-ink-muted">Tanggal Rampung</dt>
                            <dd class="font-semibold text-semantic-success-text text-right tabular-nums">{{ $work->completed_date->translatedFormat('d M Y') }}</dd>
                        </div>
                    @endif
                </dl>

                <div class="mt-5 pt-4 border-t border-line">
                    <x-ui.button :href="route('pembangunan.realisasi')" variant="secondary" class="w-full">
                        <x-ui.icon name="arrow-left" class="w-4 h-4" />
                        <span>Kembali ke Daftar Realisasi</span>
                    </x-ui.button>
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection
