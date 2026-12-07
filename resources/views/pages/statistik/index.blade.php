@extends('layouts.public')

@section('title', 'Statistik Desa | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))
@section('meta_description', 'Statistik kependudukan agregat Desa Satria Mekar per periode lengkap dengan kelompok usia, pendidikan, pekerjaan, dan distribusi wilayah.')

@section('content')
<div class="bg-surface-alt border-b border-line py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[['label' => 'Statistik Desa']]" />

        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="font-heading text-2xl sm:text-[32px] font-bold text-ink">Statistik Desa Satria Mekar</h1>
                    @if($selectedSnapshot)
                        <x-ui.badge tone="success" icon="check-circle">Data Terverifikasi</x-ui.badge>
                    @endif
                </div>
                <p class="mt-1.5 text-[15px] text-ink-muted">Data kependudukan dan sosial ekonomi desa secara agregat antar periode.</p>
            </div>

            @if($snapshots->isNotEmpty())
                <form action="{{ route('statistik.index') }}" method="GET" class="w-full sm:w-auto shrink-0">
                    <label for="periode-select" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-ink-muted">Pilih Periode Data</label>
                    <select id="periode-select"
                            name="periode"
                            @change="$el.form.submit()"
                            class="min-h-[44px] w-full sm:w-auto sm:min-w-[220px] rounded border border-line-strong bg-white px-3 text-base md:text-sm font-medium text-ink focus:border-brand-green focus:outline-none">
                        @foreach($snapshots as $snap)
                            @php $optVal = $snap->period_year.'-'.$snap->period_key; @endphp
                            <option value="{{ $optVal }}" @selected($selectedSnapshot && $selectedSnapshot->id === $snap->id)>
                                {{ $snap->periodLabel() }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-8">
    @if($selectedSnapshot)
        {{-- Panel Metadata Transparansi --}}
        <section class="rounded-lg border border-line bg-brand-mist p-5">
            <div class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-brand-forest">Periode Data</p>
                    <p class="mt-1 font-semibold text-ink">{{ $selectedSnapshot->periodLabel() }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-brand-forest">Tanggal Data / Pembaruan</p>
                    <p class="mt-1 font-medium text-ink tabular-nums">{{ $selectedSnapshot->period_date->translatedFormat('d F Y') }}</p>
                </div>
                <div class="lg:col-span-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-brand-forest">Sumber Resmi &amp; Kepatuhan Privasi</p>
                    <p class="mt-1 text-ink">{{ $selectedSnapshot->source_note }}</p>
                </div>
            </div>
            @if($selectedSnapshot->indicator_notes)
                <p class="mt-3 border-t border-line pt-3 text-xs text-ink-muted">
                    <strong>Catatan Indikator:</strong> {{ $selectedSnapshot->indicator_notes }}
                </p>
            @endif
            <p class="mt-2 text-xs text-brand-forest">
                Seluruh angka disajikan dalam bentuk statistik <strong>agregat</strong> tanpa data pribadi individu (UU No. 27 Tahun 2022).
            </p>
        </section>

        {{-- 4 Kartu KPI Utama --}}
        <section class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            <div class="rounded-lg border border-line bg-white p-3.5 sm:p-5">
                <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-ink-muted">Total Penduduk</p>
                <p class="mt-1.5 sm:mt-2 font-heading text-xl sm:text-3xl font-bold text-ink tabular-nums">
                    {{ $selectedSnapshot->population_total !== null ? number_format($selectedSnapshot->population_total, 0, ',', '.') : 'Belum tersedia' }}
                </p>
                <p class="mt-1 text-xs text-ink-muted">Jiwa (Agregat)</p>
            </div>

            <div class="rounded-lg border border-line bg-white p-3.5 sm:p-5">
                <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-ink-muted">Kepala Keluarga</p>
                <p class="mt-1.5 sm:mt-2 font-heading text-xl sm:text-3xl font-bold text-ink tabular-nums">
                    {{ $selectedSnapshot->household_total !== null ? number_format($selectedSnapshot->household_total, 0, ',', '.') : 'Belum tersedia' }}
                </p>
                <p class="mt-1 text-xs text-ink-muted">Keluarga (KK)</p>
            </div>

            <div class="rounded-lg border border-line bg-white p-3.5 sm:p-5">
                <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-ink-muted">Laki-laki</p>
                <p class="mt-1.5 sm:mt-2 font-heading text-xl sm:text-3xl font-bold text-ink tabular-nums">
                    {{ $selectedSnapshot->male_total !== null ? number_format($selectedSnapshot->male_total, 0, ',', '.') : 'Belum tersedia' }}
                </p>
                <p class="mt-1 text-xs font-medium text-brand-green tabular-nums">
                    {{ $selectedSnapshot->malePercentage() !== null ? number_format($selectedSnapshot->malePercentage(), 1, ',', '.').'% dari total' : 'Persentase belum tersedia' }}
                </p>
            </div>

            <div class="rounded-lg border border-line bg-white p-3.5 sm:p-5">
                <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-ink-muted">Perempuan</p>
                <p class="mt-1.5 sm:mt-2 font-heading text-xl sm:text-3xl font-bold text-ink tabular-nums">
                    {{ $selectedSnapshot->female_total !== null ? number_format($selectedSnapshot->female_total, 0, ',', '.') : 'Belum tersedia' }}
                </p>
                <p class="mt-1 text-xs font-medium text-brand-green tabular-nums">
                    {{ $selectedSnapshot->femalePercentage() !== null ? number_format($selectedSnapshot->femalePercentage(), 1, ',', '.').'% dari total' : 'Persentase belum tersedia' }}
                </p>
            </div>
        </section>

        {{-- Visualisasi Grafik & Tabel (2 Kolom Desktop -> 1 Kolom Mobile) --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            @foreach(\App\Enums\DemographicDimension::cases() as $dimension)
                @php
                    $items = $breakdownsByDimension[$dimension->value] ?? collect();
                    $totalDim = $items->sum('population_count');
                @endphp

                <section class="rounded-lg border border-line bg-white p-5 sm:p-6" x-data="{ showTable: {{ $dimension === \App\Enums\DemographicDimension::Region ? 'true' : 'false' }} }">
                    <div class="flex items-center justify-between gap-3 border-b border-line pb-3.5">
                        <h2 class="font-heading text-lg font-bold text-ink">{{ $dimension->label() }}</h2>
                        @if($items->isNotEmpty() && $dimension !== \App\Enums\DemographicDimension::Region)
                            <button type="button"
                                    @click="showTable = !showTable"
                                    class="min-h-[38px] shrink-0 rounded border border-line-strong bg-white px-3 py-1.5 text-xs font-medium text-ink hover:bg-surface-alt"
                                    x-text="showTable ? 'Lihat Grafik' : 'Lihat Tabel'">
                                Lihat Tabel
                            </button>
                        @endif
                    </div>

                    @if($suppressedDimensions[$dimension->value] ?? false)
                        <p class="mt-3 rounded-md border border-line bg-surface-alt px-3 py-2 text-xs text-ink-muted">
                            Beberapa rincian kecil digabungkan atau disembunyikan demi menjaga privasi. Ambang penyajian minimum: {{ config('desa.statistics.small_cell_threshold', 5) }}.
                        </p>
                    @endif

                    @if($items->isEmpty())
                        <div class="mt-4">
                            <x-ui.empty-state
                                icon="bar-chart-3"
                                :title="($suppressedDimensions[$dimension->value] ?? false) ? 'Rincian Disembunyikan Demi Privasi' : 'Data Rincian '.$dimension->label().' Belum Tersedia'"
                                :description="($suppressedDimensions[$dimension->value] ?? false) ? 'Jumlah kategori yang tersedia belum memenuhi ambang penyajian aman.' : 'Data rincian '.strtolower($dimension->label()).' untuk periode '.$selectedSnapshot->periodLabel().' belum tersedia.'"
                            />
                        </div>
                    @elseif($dimension === \App\Enums\DemographicDimension::Region)
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                                    <tr>
                                        <th class="px-3 py-2.5 border-b border-line">Wilayah</th>
                                        <th class="px-3 py-2.5 border-b border-line text-right">Jumlah</th>
                                        <th class="px-3 py-2.5 border-b border-line w-24 sm:w-32">Proporsi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach($items as $row)
                                        @php $pct = $totalDim > 0 ? round(($row->population_count / $totalDim) * 100, 1) : 0; @endphp
                                        <tr>
                                            <td class="px-3 py-3 font-medium text-ink">{{ $row->category_name }}</td>
                                            <td class="px-3 py-3 text-right font-semibold text-ink tabular-nums">{{ number_format($row->population_count, 0, ',', '.') }}</td>
                                            <td class="px-3 py-3">
                                                <div class="flex items-center gap-2">
                                                    <div class="h-1.5 flex-1 overflow-hidden rounded bg-surface-alt">
                                                        <div class="h-full bg-brand-green" style="width: {{ $pct }}%"></div>
                                                    </div>
                                                    <span class="w-10 text-right text-xs text-ink-muted tabular-nums">{{ $pct }}%</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div x-show="!showTable" class="mt-5 h-[300px] sm:h-[280px]">
                            <canvas
                                data-stat-chart
                                data-chart-type="{{ $dimension->chartType() }}"
                                data-labels='@json($items->pluck('category_name')->values())'
                                data-values='@json($items->pluck('population_count')->values())'
                                aria-label="Grafik {{ $dimension->label() }}"
                            ></canvas>
                        </div>

                        <div x-show="showTable" x-cloak class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                                    <tr>
                                        <th class="px-3 py-2.5 border-b border-line">Kategori</th>
                                        <th class="px-3 py-2.5 border-b border-line text-right">Jumlah</th>
                                        <th class="px-3 py-2.5 border-b border-line text-right">Persentase</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach($items as $row)
                                        @php $pct = $totalDim > 0 ? round(($row->population_count / $totalDim) * 100, 1) : 0; @endphp
                                        <tr>
                                            <td class="px-3 py-2.5 text-ink">{{ $row->category_name }}</td>
                                            <td class="px-3 py-2.5 text-right font-semibold text-ink tabular-nums">{{ number_format($row->population_count, 0, ',', '.') }}</td>
                                            <td class="px-3 py-2.5 text-right text-ink-muted tabular-nums">{{ number_format($pct, 1, ',', '.') }}%</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @endforeach
        </div>
    @else
        <x-ui.empty-state
            icon="bar-chart-3"
            title="Data Statistik Desa Belum Tersedia"
            description="Dataset statistik kependudukan agregat sedang dalam proses verifikasi oleh Pemerintah Desa Satria Mekar."
        />
    @endif
</div>
@endsection

@push('scripts')
@vite(['resources/js/statistik-charts.js'])
@endpush
