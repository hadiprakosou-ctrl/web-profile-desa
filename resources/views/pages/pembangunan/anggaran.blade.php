@extends('layouts.public')

@section('title', 'Transparansi Penggunaan Anggaran (APBDes) | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))
@section('meta_description', 'Transparansi Anggaran Pendapatan dan Belanja Desa (APBDes), sumber pendapatan, belanja per bidang, serta realisasi anggaran Pemerintah Desa Satria Mekar, Tambun Utara.')

@section('content')
<div class="bg-surface-alt border-b border-line pt-6 sm:pt-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[
            ['label' => 'Pembangunan & Transparansi', 'url' => route('pembangunan.index')],
            ['label' => 'APBDes & Anggaran'],
        ]" />

        <div class="flex flex-col gap-4 pb-6 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-green">Akuntabilitas Publik</p>
                <h1 class="mt-1 font-heading text-2xl sm:text-[32px] font-bold text-ink">Pembangunan dan Transparansi</h1>
                <p class="mt-2 max-w-[65ch] text-[15px] text-ink-muted">
                    Keterbukaan informasi penggunaan anggaran (APBDes) dan realisasi belanja per bidang sebagai wujud akuntabilitas Pemerintah {{ $villageProfile?->village_name ?? 'Desa Satria Mekar' }} kepada masyarakat.
                </p>
            </div>

            @if($reports->isNotEmpty())
                <form method="GET" action="{{ route('pembangunan.anggaran') }}" class="flex items-center gap-2.5 shrink-0">
                    <label for="fiscal-year-select" class="text-sm font-medium text-ink-muted whitespace-nowrap">Tahun Anggaran</label>
                    <select id="fiscal-year-select"
                            name="tahun"
                            @change="$el.form.submit()"
                            class="min-h-[42px] rounded-md border border-line-strong bg-white px-3.5 text-sm font-semibold text-ink tabular-nums focus:border-brand-green focus:outline-none">
                        @foreach($reports as $reportOption)
                            <option value="{{ $reportOption->fiscal_year }}" @selected($selectedReport?->id === $reportOption->id)>
                                {{ $reportOption->fiscal_year }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        @include('pages.pembangunan._tabs')
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-8">
    @if($selectedReport && $metrics)
        {{-- Header Ringkasan APBDes --}}
        <section class="space-y-4">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between">
                <h2 class="font-heading text-xl font-bold text-ink">
                    Ringkasan APBDes {{ $selectedReport->fiscal_year }}
                </h2>
                <p class="text-xs text-ink-muted">Sumber: {{ $selectedReport->source_note }}</p>
            </div>

            {{-- 4 KPI Ringkasan Utama --}}
            <div class="overflow-hidden rounded-lg border border-line bg-white">
                <div class="grid grid-cols-1 divide-y divide-line sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x">
                    <div class="p-5 sm:border-b lg:border-b-0 sm:border-r lg:border-r-0 border-line">
                        <p class="inline-flex items-center gap-1.5 text-xs font-medium text-ink-muted">
                            <x-ui.icon name="bar-chart-3" class="h-3.5 w-3.5 text-brand-green" />
                            <span>Pendapatan</span>
                        </p>
                        <p class="mt-2 font-heading text-2xl sm:text-[26px] font-bold text-ink tabular-nums">
                            {{ \App\Models\BudgetReport::formatCompactIdr($metrics['revenue_budget']) }}
                        </p>
                        <p class="mt-1 text-xs text-ink-muted tabular-nums">
                            {{ \App\Models\BudgetReport::formatFullIdr($metrics['revenue_budget']) }}
                        </p>
                    </div>

                    <div class="p-5 sm:border-b lg:border-b-0 border-line">
                        <p class="inline-flex items-center gap-1.5 text-xs font-medium text-ink-muted">
                            <x-ui.icon name="file-text" class="h-3.5 w-3.5 text-brand-green" />
                            <span>Belanja</span>
                        </p>
                        <p class="mt-2 font-heading text-2xl sm:text-[26px] font-bold text-ink tabular-nums">
                            {{ \App\Models\BudgetReport::formatCompactIdr($metrics['expenditure_budget']) }}
                        </p>
                        <p class="mt-1 text-xs text-ink-muted tabular-nums">
                            {{ \App\Models\BudgetReport::formatFullIdr($metrics['expenditure_budget']) }}
                        </p>
                    </div>

                    <div class="p-5 sm:border-r lg:border-r-0 border-line">
                        <p class="inline-flex items-center gap-1.5 text-xs font-medium text-ink-muted">
                            <x-ui.icon name="target" class="h-3.5 w-3.5 text-brand-green" />
                            <span>Surplus / Defisit</span>
                        </p>
                        <p class="mt-2 font-heading text-2xl sm:text-[26px] font-bold tabular-nums {{ $metrics['surplus_budget'] < 0 ? 'text-semantic-danger-text' : 'text-ink' }}">
                            {{ \App\Models\BudgetReport::formatCompactIdr($metrics['surplus_budget']) }}
                        </p>
                        <p class="mt-1 text-xs text-ink-muted">
                            {{ $metrics['surplus_budget'] < 0 ? 'Ditutup pembiayaan netto' : 'Selisih anggaran pendapatan & belanja' }}
                        </p>
                    </div>

                    <div class="p-5">
                        <p class="inline-flex items-center gap-1.5 text-xs font-medium text-ink-muted">
                            <x-ui.icon name="landmark" class="h-3.5 w-3.5 text-brand-green" />
                            <span>Pembiayaan Netto</span>
                        </p>
                        <p class="mt-2 font-heading text-2xl sm:text-[26px] font-bold text-ink tabular-nums">
                            {{ \App\Models\BudgetReport::formatCompactIdr($metrics['financing_budget']) }}
                        </p>
                        <p class="mt-1 text-xs text-ink-muted">
                            {{ $metrics['financing_items']->first()?->category_name ?? 'SiLPA tahun sebelumnya' }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- 2 Kolom: Sumber Pendapatan (Doughnut) & Belanja per Bidang (Progress Bars) --}}
        <section class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Sumber Pendapatan --}}
            <div class="lg:col-span-5 rounded-lg border border-line bg-white p-5 sm:p-6 flex flex-col">
                <h3 class="font-heading text-base font-bold text-ink">Sumber Pendapatan</h3>

                @if($metrics['revenue_items']->isNotEmpty())
                    @php
                        $svgRadius = 42;
                        $svgCircumference = 2 * M_PI * $svgRadius;
                        $svgTotalBudget = max(1, (int) $metrics['revenue_items']->sum('budget_amount'));
                        $svgOffset = 0.0;
                    @endphp
                    <div class="mt-4 flex items-center justify-center">
                        <svg data-stat-chart
                             data-chart-type="doughnut"
                             role="img"
                             aria-label="Grafik Sumber Pendapatan APBDes {{ $selectedReport->fiscal_year }}"
                             viewBox="0 0 120 120"
                             class="h-[200px] w-[200px]">
                            <circle cx="60" cy="60" r="{{ $svgRadius }}" fill="none" stroke="#E6EEF5" stroke-width="20" />
                            @foreach($metrics['revenue_items'] as $rev)
                                @php
                                    $sliceRatio = $rev['budget_amount'] / $svgTotalBudget;
                                    $arcLen = max(0.0, $sliceRatio * $svgCircumference);
                                @endphp
                                @if($arcLen > 0)
                                    <circle cx="60"
                                            cy="60"
                                            r="{{ $svgRadius }}"
                                            fill="none"
                                            stroke="{{ $rev['color'] }}"
                                            stroke-width="20"
                                            stroke-dasharray="{{ number_format($arcLen, 2, '.', '') }} {{ number_format($svgCircumference, 2, '.', '') }}"
                                            stroke-dashoffset="{{ number_format(-$svgOffset, 2, '.', '') }}"
                                            transform="rotate(-90 60 60)">
                                        <title>{{ $rev['name'] }}: {{ \App\Models\BudgetReport::formatCompactIdr($rev['budget_amount']) }} ({{ number_format($rev['share_pct'], 1, ',', '.') }}%)</title>
                                    </circle>
                                    @php $svgOffset += $arcLen; @endphp
                                @endif
                            @endforeach
                            <text x="60" y="56" text-anchor="middle" fill="#4A6073" font-size="7" font-weight="600">TOTAL</text>
                            <text x="60" y="68" text-anchor="middle" fill="#081D2E" font-size="9.5" font-weight="700">{{ \App\Models\BudgetReport::formatCompactIdr($metrics['revenue_budget']) }}</text>
                        </svg>
                    </div>

                    <ul class="mt-5 divide-y divide-line text-sm">
                        @foreach($metrics['revenue_items'] as $rev)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <span class="flex items-center gap-2 min-w-0">
                                    <span class="h-2.5 w-2.5 rounded-xs shrink-0" style="background-color: {{ $rev['color'] }}" aria-hidden="true"></span>
                                    <span class="truncate text-ink">{{ $rev['name'] }}</span>
                                </span>
                                <span class="shrink-0 font-semibold text-ink tabular-nums text-xs sm:text-sm">
                                    {{ \App\Models\BudgetReport::formatCompactIdr($rev['budget_amount']) }}
                                    <span class="text-ink-muted font-normal">&bull; {{ number_format($rev['share_pct'], 1, ',', '.') }}%</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-4 text-sm text-ink-muted">Rincian sumber pendapatan belum tersedia untuk tahun anggaran ini.</p>
                @endif
            </div>

            {{-- Belanja per Bidang --}}
            <div class="lg:col-span-7 rounded-lg border border-line bg-white p-5 sm:p-6">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-heading text-base font-bold text-ink">Belanja per Bidang</h3>
                    <span class="text-xs text-ink-muted">Proporsi Pagu Anggaran</span>
                </div>

                @if($metrics['expenditure_items']->isNotEmpty())
                    <div class="mt-5 space-y-5">
                        @foreach($metrics['expenditure_items'] as $exp)
                            <div>
                                <div class="flex flex-wrap items-baseline justify-between gap-2 text-sm">
                                    <span class="font-medium text-ink">{{ $exp['name'] }}</span>
                                    <span class="font-semibold text-ink tabular-nums">
                                        {{ \App\Models\BudgetReport::formatCompactIdr($exp['budget_amount']) }}
                                        <span class="text-xs font-normal text-ink-muted">({{ number_format($exp['share_pct'], 1, ',', '.') }}%)</span>
                                    </span>
                                </div>
                                <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-surface-alt">
                                    <div class="h-full rounded-full bg-brand-forest" style="width: {{ max(4, $exp['bar_width_pct']) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-4 text-sm text-ink-muted">Rincian belanja per bidang belum tersedia untuk tahun anggaran ini.</p>
                @endif
            </div>
        </section>

        {{-- Tabel Realisasi Anggaran --}}
        <section class="rounded-lg border border-line bg-white overflow-hidden">
            <div class="flex flex-col gap-1 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <h3 class="font-heading text-base font-bold text-ink">Realisasi Anggaran</h3>
                <p class="text-xs text-ink-muted tabular-nums">
                    @if($selectedReport->realization_cutoff_date)
                        Per {{ $selectedReport->realization_cutoff_date->translatedFormat('d F Y') }}
                    @else
                        Periode Tahun Anggaran {{ $selectedReport->fiscal_year }}
                    @endif
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="bg-surface-alt text-xs font-semibold uppercase tracking-wide text-ink-muted">
                        <tr>
                            <th class="px-5 py-3 border-b border-line">Uraian</th>
                            <th class="px-5 py-3 border-b border-line text-right">Anggaran</th>
                            <th class="px-5 py-3 border-b border-line text-right">Realisasi</th>
                            <th class="px-5 py-3 border-b border-line w-44">Capaian</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        {{-- 1. Pendapatan Desa --}}
                        <tr class="bg-brand-mist/35 font-semibold text-ink">
                            <td class="px-5 py-3.5">Pendapatan Desa</td>
                            <td class="px-5 py-3.5 text-right tabular-nums">{{ \App\Models\BudgetReport::formatFullIdr($metrics['revenue_budget']) }}</td>
                            <td class="px-5 py-3.5 text-right tabular-nums">{{ \App\Models\BudgetReport::formatFullIdr($metrics['revenue_realized']) }}</td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-surface-alt">
                                        <div class="h-full rounded-full bg-brand-forest" style="width: {{ min(100, $metrics['revenue_pct']) }}%"></div>
                                    </div>
                                    <span class="w-11 text-right text-xs font-semibold tabular-nums">{{ number_format($metrics['revenue_pct'], 0) }}%</span>
                                </div>
                            </td>
                        </tr>
                        @foreach($metrics['revenue_items'] as $rev)
                            <tr>
                                <td class="px-5 py-3 pl-9 text-ink-muted">{{ $rev['name'] }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink">{{ \App\Models\BudgetReport::formatFullIdr($rev['budget_amount']) }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink">{{ \App\Models\BudgetReport::formatFullIdr($rev['realized_amount']) }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface-alt">
                                            <div class="h-full rounded-full bg-brand-paddy" style="width: {{ min(100, $rev['realization_pct']) }}%"></div>
                                        </div>
                                        <span class="w-11 text-right text-xs text-ink-muted tabular-nums">{{ number_format($rev['realization_pct'], 0) }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach

                        {{-- 2. Belanja Desa --}}
                        <tr class="bg-brand-mist/35 font-semibold text-ink">
                            <td class="px-5 py-3.5">Belanja Desa</td>
                            <td class="px-5 py-3.5 text-right tabular-nums">{{ \App\Models\BudgetReport::formatFullIdr($metrics['expenditure_budget']) }}</td>
                            <td class="px-5 py-3.5 text-right tabular-nums">{{ \App\Models\BudgetReport::formatFullIdr($metrics['expenditure_realized']) }}</td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-surface-alt">
                                        <div class="h-full rounded-full bg-brand-forest" style="width: {{ min(100, $metrics['expenditure_pct']) }}%"></div>
                                    </div>
                                    <span class="w-11 text-right text-xs font-semibold tabular-nums">{{ number_format($metrics['expenditure_pct'], 0) }}%</span>
                                </div>
                            </td>
                        </tr>
                        @foreach($metrics['expenditure_items'] as $exp)
                            <tr>
                                <td class="px-5 py-3 pl-9 text-ink-muted">{{ $exp['name'] }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink">{{ \App\Models\BudgetReport::formatFullIdr($exp['budget_amount']) }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink">{{ \App\Models\BudgetReport::formatFullIdr($exp['realized_amount']) }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface-alt">
                                            <div class="h-full rounded-full bg-brand-green" style="width: {{ min(100, $exp['realization_pct']) }}%"></div>
                                        </div>
                                        <span class="w-11 text-right text-xs text-ink-muted tabular-nums">{{ number_format($exp['realization_pct'], 0) }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach

                        {{-- 3. Pembiayaan Netto --}}
                        <tr class="bg-brand-mist/35 font-semibold text-ink">
                            <td class="px-5 py-3.5">Pembiayaan</td>
                            <td class="px-5 py-3.5 text-right tabular-nums">{{ \App\Models\BudgetReport::formatFullIdr($metrics['financing_budget']) }}</td>
                            <td class="px-5 py-3.5 text-right tabular-nums">{{ \App\Models\BudgetReport::formatFullIdr($metrics['financing_realized']) }}</td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-surface-alt">
                                        <div class="h-full rounded-full bg-brand-forest" style="width: {{ min(100, $metrics['financing_pct']) }}%"></div>
                                    </div>
                                    <span class="w-11 text-right text-xs font-semibold tabular-nums">{{ number_format($metrics['financing_pct'], 0) }}%</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            @if($selectedReport->notes)
                <div class="border-t border-line bg-surface-alt px-5 py-3.5 text-xs text-ink-muted">
                    <strong>Catatan:</strong> {{ $selectedReport->notes }}
                </div>
            @endif
        </section>
    @else
        <x-ui.empty-state
            icon="bar-chart-3"
            title="Laporan APBDes Belum Dipublikasikan"
            description="Data ringkasan penggunaan anggaran dan realisasi APBDes sedang dalam proses verifikasi oleh Pemerintah Desa."
        />
    @endif
</div>
@endsection
