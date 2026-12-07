@extends('layouts.public')

@section('title', 'Monitoring & Realisasi Pembangunan Desa | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))
@section('meta_description', 'Pantau progres fisik, realisasi anggaran, lokasi pelaksanaan, dan dokumentasi lapangan kegiatan pembangunan Desa Satria Mekar.')

@section('content')
<div class="bg-surface-alt border-b border-line pt-6 sm:pt-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[
            ['label' => 'Pembangunan & Transparansi', 'url' => route('pembangunan.index')],
            ['label' => 'Realisasi Pembangunan'],
        ]" />

        <div class="flex flex-col gap-4 pb-6 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-green">Monitoring Pelaksanaan</p>
                <h1 class="mt-1 font-heading text-2xl sm:text-[32px] font-bold text-ink">Realisasi Pembangunan Desa</h1>
                <p class="mt-2 max-w-[65ch] text-[15px] text-ink-muted">
                    Transparansi progres fisik pekerjaan lapangan, lokasi dusun, pelaksana kegiatan (TPK), serta serapan anggaran pembangunan {{ $villageProfile?->village_name ?? 'Desa Satria Mekar' }}.
                </p>
            </div>
        </div>

        @include('pages.pembangunan._tabs')
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-8">
    {{-- Filter Bar --}}
    <form action="{{ route('pembangunan.realisasi') }}" method="GET" class="rounded-lg border border-line bg-white p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12">
            <div class="lg:col-span-3">
                <label for="work-year" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-ink-muted">Tahun Anggaran</label>
                <select id="work-year" name="tahun" class="w-full min-h-[42px] rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                    <option value="">Semua Tahun</option>
                    @foreach($years as $yr)
                        <option value="{{ $yr }}" @selected((string) $year === (string) $yr)>TA {{ $yr }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-4">
                <label for="work-status" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-ink-muted">Status Pelaksanaan</label>
                <select id="work-status" name="status" class="w-full min-h-[42px] rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                    <option value="">Semua Status</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-3">
                <label for="work-dusun" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-ink-muted">Wilayah Dusun</label>
                <select id="work-dusun" name="dusun" class="w-full min-h-[42px] rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                    <option value="">Semua Dusun</option>
                    @foreach($dusuns as $dusun)
                        <option value="{{ $dusun->unit_code }}" @selected($dusunCode === $dusun->unit_code)>{{ $dusun->unit_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2 flex items-end gap-2">
                <x-ui.button type="submit" variant="primary" class="w-full">Terapkan</x-ui.button>
            </div>
        </div>
    </form>

    {{-- 4 KPI Ringkasan Realisasi --}}
    <section class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div class="rounded-lg border border-line bg-white p-4 sm:p-5">
            <p class="text-xs font-medium text-ink-muted">Total Kegiatan</p>
            <p class="mt-2 font-heading text-2xl font-bold text-ink tabular-nums">{{ $summary['total_works'] }} Kegiatan</p>
            <p class="mt-1 text-xs text-brand-green font-medium tabular-nums">{{ $summary['completed_works'] }} selesai 100%</p>
        </div>
        <div class="rounded-lg border border-line bg-white p-4 sm:p-5">
            <p class="text-xs font-medium text-ink-muted">Total Pagu Kegiatan</p>
            <p class="mt-2 font-heading text-2xl font-bold text-ink tabular-nums">{{ \App\Models\BudgetReport::formatCompactIdr($summary['total_budget']) }}</p>
            <p class="mt-1 text-xs text-ink-muted tabular-nums">{{ \App\Models\BudgetReport::formatFullIdr($summary['total_budget']) }}</p>
        </div>
        <div class="rounded-lg border border-line bg-white p-4 sm:p-5">
            <p class="text-xs font-medium text-ink-muted">Realisasi Serapan</p>
            <p class="mt-2 font-heading text-2xl font-bold text-ink tabular-nums">{{ \App\Models\BudgetReport::formatCompactIdr($summary['total_realized']) }}</p>
            <p class="mt-1 text-xs text-ink-muted tabular-nums">{{ \App\Models\BudgetReport::formatFullIdr($summary['total_realized']) }}</p>
        </div>
        <div class="rounded-lg border border-line bg-white p-4 sm:p-5">
            <p class="text-xs font-medium text-ink-muted">Rata-rata Progres Fisik</p>
            <p class="mt-2 font-heading text-2xl font-bold text-brand-forest tabular-nums">{{ $summary['avg_progress_pct'] }}%</p>
            <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-surface-alt">
                <div class="h-full rounded-full bg-brand-forest" style="width: {{ min(100, $summary['avg_progress_pct']) }}%"></div>
            </div>
        </div>
    </section>

    {{-- Daftar Kartu Kegiatan Pembangunan --}}
    @if($works->isNotEmpty())
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach($works as $work)
                @php
                    $cover = $work->afterMedia ?? $work->beforeMedia;
                @endphp
                <article class="flex flex-col overflow-hidden rounded-lg border border-line bg-white transition-colors duration-150 hover:border-line-strong">
                    <a href="{{ route('pembangunan.realisasi.show', $work->slug) }}"
                       aria-label="Lihat progres {{ $work->title }}"
                       class="block aspect-[16/10] w-full overflow-hidden bg-brand-mist">
                        @if($cover?->publicUrl())
                            <img src="{{ $cover->publicUrl() }}" alt="{{ $work->title }}" width="640" height="400" class="h-full w-full object-cover" loading="lazy" decoding="async">
                        @else
                            <div class="flex h-full w-full items-center justify-center text-brand-forest">
                                <x-ui.icon name="building" class="w-10 h-10 opacity-50" />
                            </div>
                        @endif
                    </a>

                    <div class="flex flex-1 flex-col p-5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <x-ui.badge :tone="$work->work_status->badgeTone()">{{ $work->work_status->label() }}</x-ui.badge>
                            <span class="font-semibold text-ink-muted tabular-nums">TA {{ $work->fiscal_year }}</span>
                        </div>

                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-green">{{ $work->sector }}</p>
                            <h2 class="mt-1 font-heading text-base font-bold leading-snug text-ink line-clamp-2">
                                <a href="{{ route('pembangunan.realisasi.show', $work->slug) }}" class="hover:text-brand-forest hover:underline">
                                    {{ $work->title }}
                                </a>
                            </h2>
                            <p class="mt-1 text-xs text-ink-muted">
                                {{ $work->administrativeUnit?->unit_name ? $work->administrativeUnit->unit_name.' • ' : '' }}{{ $work->location_note }}
                            </p>
                        </div>

                        <div class="space-y-1.5 pt-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-ink-muted">Progres Fisik</span>
                                <span class="font-bold text-ink tabular-nums">{{ $work->physical_progress_pct }}%</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-surface-alt">
                                <div class="h-full rounded-full {{ $work->physical_progress_pct >= 100 ? 'bg-semantic-success-text' : 'bg-brand-forest' }}"
                                     style="width: {{ min(100, $work->physical_progress_pct) }}%"></div>
                            </div>
                        </div>

                        <div class="mt-auto border-t border-line pt-3 flex items-center justify-between gap-2 text-xs">
                            <div>
                                <span class="block text-ink-muted">Realisasi / Pagu</span>
                                <span class="font-semibold text-ink tabular-nums">
                                    {{ \App\Models\BudgetReport::formatCompactIdr($work->realized_amount) }}
                                    <span class="text-ink-muted font-normal">/ {{ \App\Models\BudgetReport::formatCompactIdr($work->budget_amount) }}</span>
                                </span>
                            </div>
                            <a href="{{ route('pembangunan.realisasi.show', $work->slug) }}"
                               class="inline-flex items-center gap-1 font-semibold text-brand-forest hover:underline shrink-0">
                                <span>Detail<span class="sr-only"> {{ $work->title }}</span></span>
                                <x-ui.icon name="arrow-right" class="w-3.5 h-3.5" />
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <x-ui.pagination :paginator="$works" />
    @else
        <x-ui.empty-state
            icon="building"
            title="Belum Ada Data Monitoring Pembangunan"
            description="Catatan pelaksanaan kegiatan fisik dan serapan anggaran akan tampil setelah diterbitkan oleh Pemerintah Desa."
        />
    @endif
</div>
@endsection
