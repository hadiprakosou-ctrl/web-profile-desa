@extends('layouts.admin')

@section('page_title', $snapshot->exists ? 'Kelola Snapshot: '.$snapshot->periodLabel() : 'Buat Snapshot Statistik Baru')
@section('back_url', route('admin.statistik.index'))
@section('back_label', 'Data Statistik')
@section('back_short_label', 'Statistik')

@section('content')
<div class="space-y-8">
    <form action="{{ $snapshot->exists ? route('admin.statistik.update', $snapshot) : route('admin.statistik.store') }}" method="POST" class="rounded-lg border border-line bg-white p-6 space-y-5">
        @csrf
        @if($snapshot->exists) @method('PUT') @endif

        <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-3">Ringkasan Angka Agregat &amp; Sumber Data</h2>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <x-forms.input name="period_year" label="Tahun Periode" type="number" :value="$snapshot->period_year ?: date('Y')" required />
            <x-forms.input name="period_key" label="Kunci Periode" :value="$snapshot->period_key ?: 'semester_1'" required helper="Contoh: semester_1, semester_2, tahunan" />
            <x-forms.input name="period_date" label="Tanggal Cut-off Data" type="date" :value="$snapshot->period_date?->format('Y-m-d')" required />
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-4">
            <x-forms.input name="population_total" label="Total Penduduk" type="number" :value="$snapshot->population_total" />
            <x-forms.input name="household_total" label="Kepala Keluarga (KK)" type="number" :value="$snapshot->household_total" />
            <x-forms.input name="male_total" label="Laki-laki" type="number" :value="$snapshot->male_total" />
            <x-forms.input name="female_total" label="Perempuan" type="number" :value="$snapshot->female_total" />
        </div>

        <x-forms.input name="source_note" label="Sumber Data Resmi" :value="$snapshot->source_note" required helper="Contoh: Buku Induk Penduduk Desa Satriamekar Semester I 2026" />
        <x-forms.textarea name="indicator_notes" label="Catatan / Definisi Indikator (Opsional)" :value="$snapshot->indicator_notes" rows="2" />

        @if($snapshot->exists && $smallCellBreakdownCount > 0)
            <div class="rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
                <p class="font-semibold">Telaah privasi diperlukan</p>
                <p class="mt-1">{{ $smallCellBreakdownCount }} rincian memiliki nilai di bawah ambang {{ $smallCellThreshold }}. Rincian tersebut akan digabung atau disembunyikan pada halaman publik.</p>
                <label class="mt-3 flex items-start gap-2">
                    <input type="checkbox" name="privacy_review_confirmed" value="1" @checked(old('privacy_review_confirmed')) class="mt-0.5 h-4 w-4 rounded border-line-strong text-brand-green">
                    <span>Saya telah meninjau rincian statistik dan memahami perlindungan privasi sebelum publikasi.</span>
                </label>
                @error('privacy_review_confirmed')
                    <p class="mt-2 text-[13px] font-medium text-semantic-danger-text">{{ $message }}</p>
                @enderror
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
            <a href="{{ route('admin.statistik.index') }}" class="text-sm font-medium text-ink-muted hover:text-ink">&larr; Kembali</a>
            <div class="flex flex-wrap gap-2">
                <x-ui.button type="submit" name="workflow_action" value="draft" variant="neutral">Simpan Draft</x-ui.button>
                <x-ui.button type="submit" name="workflow_action" value="pending_review" variant="secondary">Ajukan Review</x-ui.button>
                @can('statistics.publish')
                    <x-ui.button type="submit" name="workflow_action" value="publish" variant="primary">Terbitkan Statistik</x-ui.button>
                @endcan
            </div>
        </div>
    </form>

    @if($snapshot->exists)
        @php
            $dimensionTotals = $snapshot->breakdowns
                ->groupBy(fn ($item) => $item->dimension->value)
                ->map(fn ($group) => $group->sum('population_count'));
        @endphp
        <section class="rounded-lg border border-line bg-white p-6 space-y-5" x-data="{ activeDim: 'all' }">
            <div class="flex flex-col gap-2 border-b border-line pb-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-heading text-base font-bold text-ink">Rincian Dimensi (Usia, Pendidikan, Pekerjaan, Wilayah)</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">Ubah angka pada setiap baris langsung di tabel lalu klik <strong>Simpan</strong>, atau tambahkan baris rincian baru.</p>
                </div>
                @if($snapshot->population_total !== null)
                    <span class="rounded bg-brand-mist px-3 py-1 text-xs font-semibold text-brand-forest tabular-nums">
                        Acuan Total Penduduk: {{ number_format($snapshot->population_total, 0, ',', '.') }} jiwa
                    </span>
                @endif
            </div>

            {{-- Ringkasan & Filter Tab Dimensi --}}
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        @click="activeDim = 'all'"
                        :class="activeDim === 'all' ? 'border-brand-green bg-brand-mist text-brand-forest font-semibold' : 'border-line bg-white text-ink-muted hover:text-ink'"
                        class="min-h-[36px] rounded-md border px-3 py-1.5 text-xs">
                    Semua ({{ $snapshot->breakdowns->count() }})
                </button>
                @foreach(\App\Enums\DemographicDimension::cases() as $dim)
                    @php $dimSum = (int) ($dimensionTotals[$dim->value] ?? 0); @endphp
                    <button type="button"
                            @click="activeDim = '{{ $dim->value }}'"
                            :class="activeDim === '{{ $dim->value }}' ? 'border-brand-green bg-brand-mist text-brand-forest font-semibold' : 'border-line bg-white text-ink-muted hover:text-ink'"
                            class="min-h-[36px] rounded-md border px-3 py-1.5 text-xs tabular-nums">
                        {{ $dim->label() }} ({{ number_format($dimSum, 0, ',', '.') }})
                    </button>
                @endforeach
            </div>

            {{-- Form Tambah Baris Rincian Baru --}}
            <form action="{{ route('admin.statistik.breakdowns.store', $snapshot) }}" method="POST" class="grid grid-cols-1 gap-4 rounded-md border border-line bg-surface-alt p-4 sm:grid-cols-12">
                @csrf
                <div class="sm:col-span-3">
                    <x-forms.select name="dimension" label="Tambah: Dimensi" required>
                        @foreach(\App\Enums\DemographicDimension::cases() as $dim)
                            <option value="{{ $dim->value }}">{{ $dim->label() }}</option>
                        @endforeach
                    </x-forms.select>
                </div>
                <div class="sm:col-span-3">
                    <x-forms.input name="category_name" label="Nama Kelompok / Kategori" required />
                </div>
                <div class="sm:col-span-2">
                    <x-forms.input name="population_count" label="Jumlah" type="number" min="0" required />
                </div>
                <div class="sm:col-span-2">
                    <x-forms.select name="administrative_unit_id" label="Unit Wilayah">
                        <option value="">-- Umum --</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->unit_name }}</option>
                        @endforeach
                    </x-forms.select>
                </div>
                <div class="sm:col-span-1">
                    <x-forms.input name="sort_order" label="Urut" type="number" value="0" required />
                </div>
                <div class="sm:col-span-1 flex items-end">
                    <x-ui.button type="submit" variant="primary" class="w-full">Tambah</x-ui.button>
                </div>
            </form>

            @if($snapshot->breakdowns->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                            <tr>
                                <th class="px-3 py-2.5 border-b border-line">Dimensi</th>
                                <th class="px-3 py-2.5 border-b border-line">Kategori</th>
                                <th class="px-3 py-2.5 border-b border-line">Wilayah</th>
                                <th class="px-3 py-2.5 border-b border-line text-right">Jumlah</th>
                                <th class="px-3 py-2.5 border-b border-line text-right">Urut</th>
                                <th class="px-3 py-2.5 border-b border-line text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach($snapshot->breakdowns as $row)
                                @php $rowFormId = 'breakdown-update-' . $row->id; @endphp
                                <tr x-show="activeDim === 'all' || activeDim === '{{ $row->dimension->value }}'">
                                    <td class="px-3 py-2.5 font-medium text-brand-forest whitespace-nowrap">
                                        <form id="{{ $rowFormId }}" action="{{ route('admin.statistik.breakdowns.update', [$snapshot, $row]) }}" method="POST">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="dimension" value="{{ $row->dimension->value }}">
                                        </form>
                                        {{ $row->dimension->label() }}
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <input type="text"
                                               form="{{ $rowFormId }}"
                                               name="category_name"
                                               value="{{ $row->category_name }}"
                                               required
                                               aria-label="Nama kategori {{ $row->category_name }}"
                                               class="min-h-[36px] w-full min-w-[160px] rounded border border-line-strong bg-white px-2.5 py-1 text-sm text-ink focus:border-brand-green focus:outline-none">
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <select form="{{ $rowFormId }}"
                                                name="administrative_unit_id"
                                                aria-label="Unit wilayah {{ $row->category_name }}"
                                                class="min-h-[36px] w-full min-w-[120px] rounded border border-line-strong bg-white px-2 py-1 text-xs text-ink focus:border-brand-green focus:outline-none">
                                            <option value="">-- Umum --</option>
                                            @foreach($units as $unit)
                                                <option value="{{ $unit->id }}" @selected($row->administrative_unit_id === $unit->id)>{{ $unit->unit_name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-3 py-2.5 text-right">
                                        <input type="number"
                                               form="{{ $rowFormId }}"
                                               name="population_count"
                                               min="0"
                                               value="{{ $row->population_count }}"
                                               required
                                               aria-label="Jumlah penduduk {{ $row->category_name }}"
                                               class="min-h-[36px] w-24 rounded border border-line-strong bg-white px-2.5 py-1 text-right font-semibold tabular-nums text-sm text-ink focus:border-brand-green focus:outline-none">
                                    </td>
                                    <td class="px-3 py-2.5 text-right">
                                        <input type="number"
                                               form="{{ $rowFormId }}"
                                               name="sort_order"
                                               min="0"
                                               max="999"
                                               value="{{ $row->sort_order }}"
                                               required
                                               aria-label="Urutan {{ $row->category_name }}"
                                               class="min-h-[36px] w-16 rounded border border-line-strong bg-white px-2 py-1 text-right tabular-nums text-xs text-ink focus:border-brand-green focus:outline-none">
                                    </td>
                                    <td class="px-3 py-2.5 text-right whitespace-nowrap space-x-1">
                                        <x-ui.button type="submit" form="{{ $rowFormId }}" variant="secondary" size="sm">Simpan</x-ui.button>
                                        <form action="{{ route('admin.statistik.breakdowns.destroy', [$snapshot, $row]) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" variant="danger" size="sm">Hapus</x-ui.button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
</div>
@endsection
