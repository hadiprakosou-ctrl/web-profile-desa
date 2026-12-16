@extends('layouts.admin')

@section('page_title', $budget->exists ? 'Kelola APBDes TA '.$budget->fiscal_year : 'Buat Laporan APBDes Baru')
@section('back_url', route('admin.anggaran.index'))
@section('back_label', 'Daftar Anggaran')
@section('back_short_label', 'Anggaran')

@section('content')
<div class="space-y-8">
    <form action="{{ $budget->exists ? route('admin.anggaran.update', $budget) : route('admin.anggaran.store') }}" method="POST" class="rounded-lg border border-line bg-white p-6 space-y-5">
        @csrf
        @if($budget->exists) @method('PUT') @endif

        <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-3">Identitas &amp; Sumber Hukum APBDes</h2>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <x-forms.input name="fiscal_year" label="Tahun Anggaran" type="number" :value="$budget->fiscal_year ?: date('Y')" required />
            <x-forms.input name="title" label="Judul Laporan APBDes" :value="$budget->title ?: 'APBDes Tahun Anggaran '.date('Y')" required />
            <x-forms.input name="realization_cutoff_date" label="Tanggal Cut-off Realisasi" type="date" :value="$budget->realization_cutoff_date?->format('Y-m-d')" />
        </div>

        <x-forms.input name="source_note" label="Sumber Resmi (Perdes / Nomor)" :value="$budget->source_note" required helper="Contoh: Perdes APBDes No. 03 Tahun 2026" />
        <x-forms.textarea name="notes" label="Catatan Penjelasan (Opsional)" :value="$budget->notes" rows="2" />

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
            <a href="{{ route('admin.anggaran.index') }}" class="text-sm font-medium text-ink-muted hover:text-ink">&larr; Kembali</a>
            <div class="flex flex-wrap gap-2">
                <x-ui.button type="submit" name="workflow_action" value="draft" variant="neutral">Simpan Draft</x-ui.button>
                <x-ui.button type="submit" name="workflow_action" value="pending_review" variant="secondary">Ajukan Review</x-ui.button>
                @can('budgets.publish')
                    <x-ui.button type="submit" name="workflow_action" value="publish" variant="primary">Terbitkan APBDes</x-ui.button>
                @endcan
            </div>
        </div>
    </form>

    @if($budget->exists)
        @php
            $revTotal = $budget->totalBudget(\App\Enums\BudgetSection::Revenue);
            $expTotal = $budget->totalBudget(\App\Enums\BudgetSection::Expenditure);
            $surplus = $budget->surplusDeficitBudget();
            $finTotal = $budget->totalBudget(\App\Enums\BudgetSection::Financing);
        @endphp

        {{-- Ringkasan Kalkulasi Otomatis --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-lg border border-line bg-white p-4">
                <p class="text-xs text-ink-muted">Total Pagu Pendapatan</p>
                <p class="mt-1 font-heading text-lg font-bold text-ink tabular-nums">{{ \App\Models\BudgetReport::formatFullIdr($revTotal) }}</p>
            </div>
            <div class="rounded-lg border border-line bg-white p-4">
                <p class="text-xs text-ink-muted">Total Pagu Belanja</p>
                <p class="mt-1 font-heading text-lg font-bold text-ink tabular-nums">{{ \App\Models\BudgetReport::formatFullIdr($expTotal) }}</p>
            </div>
            <div class="rounded-lg border border-line bg-white p-4">
                <p class="text-xs text-ink-muted">Surplus / Defisit</p>
                <p class="mt-1 font-heading text-lg font-bold tabular-nums {{ $surplus < 0 ? 'text-semantic-danger-text' : 'text-ink' }}">{{ \App\Models\BudgetReport::formatFullIdr($surplus) }}</p>
            </div>
            <div class="rounded-lg border border-line bg-white p-4">
                <p class="text-xs text-ink-muted">Pembiayaan Netto</p>
                <p class="mt-1 font-heading text-lg font-bold text-ink tabular-nums">{{ \App\Models\BudgetReport::formatFullIdr($finTotal) }}</p>
            </div>
        </div>

        {{-- Rincian Pos Anggaran & Edit Inline --}}
        <section class="rounded-lg border border-line bg-white p-6 space-y-5" x-data="{ activeSection: 'all' }">
            <div class="flex flex-col gap-2 border-b border-line pb-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-heading text-base font-bold text-ink">Rincian Pos Pendapatan, Belanja per Bidang, &amp; Pembiayaan</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">Masukkan angka nominal Rupiah penuh tanpa titik/koma (contoh: <code>1240000000</code>).</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        @click="activeSection = 'all'"
                        :class="activeSection === 'all' ? 'border-brand-green bg-brand-mist text-brand-forest font-semibold' : 'border-line bg-white text-ink-muted'"
                        class="min-h-[36px] rounded-md border px-3 py-1.5 text-xs">
                    Semua ({{ $budget->entries->count() }})
                </button>
                @foreach(\App\Enums\BudgetSection::cases() as $sec)
                    <button type="button"
                            @click="activeSection = '{{ $sec->value }}'"
                            :class="activeSection === '{{ $sec->value }}' ? 'border-brand-green bg-brand-mist text-brand-forest font-semibold' : 'border-line bg-white text-ink-muted'"
                            class="min-h-[36px] rounded-md border px-3 py-1.5 text-xs">
                        {{ $sec->label() }}
                    </button>
                @endforeach
            </div>

            {{-- Form Tambah Pos Baru --}}
            <form action="{{ route('admin.anggaran.entries.store', $budget) }}" method="POST" class="grid grid-cols-1 gap-4 rounded-md border border-line bg-surface-alt p-4 sm:grid-cols-12">
                @csrf
                <div class="sm:col-span-3">
                    <x-forms.select name="section" label="Kelompok Seksi" required>
                        @foreach(\App\Enums\BudgetSection::cases() as $sec)
                            <option value="{{ $sec->value }}">{{ $sec->label() }}</option>
                        @endforeach
                    </x-forms.select>
                </div>
                <div class="sm:col-span-3">
                    <x-forms.input name="category_name" label="Uraian / Bidang / Sumber" required />
                </div>
                <div class="sm:col-span-2">
                    <x-forms.input name="budget_amount" label="Pagu Anggaran (Rp)" type="number" min="0" required />
                </div>
                <div class="sm:col-span-2">
                    <x-forms.input name="realized_amount" label="Realisasi (Rp)" type="number" min="0" value="0" required />
                </div>
                <div class="sm:col-span-1">
                    <x-forms.input name="sort_order" label="Urut" type="number" min="0" value="1" required />
                </div>
                <div class="sm:col-span-1 flex items-end">
                    <x-ui.button type="submit" variant="primary" class="w-full">Tambah</x-ui.button>
                </div>
            </form>

            @if($budget->entries->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                            <tr>
                                <th class="px-3 py-2.5 border-b border-line">Seksi</th>
                                <th class="px-3 py-2.5 border-b border-line">Uraian Pos</th>
                                <th class="px-3 py-2.5 border-b border-line text-right">Anggaran (Rp)</th>
                                <th class="px-3 py-2.5 border-b border-line text-right">Realisasi (Rp)</th>
                                <th class="px-3 py-2.5 border-b border-line text-right">Urut</th>
                                <th class="px-3 py-2.5 border-b border-line text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach($budget->entries as $entry)
                                @php $entryFormId = 'budget-entry-'.$entry->id; @endphp
                                <tr x-show="activeSection === 'all' || activeSection === '{{ $entry->section->value }}'">
                                    <td class="px-3 py-2.5 font-medium text-brand-forest whitespace-nowrap">
                                        <form id="{{ $entryFormId }}" action="{{ route('admin.anggaran.entries.update', [$budget, $entry]) }}" method="POST">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="section" value="{{ $entry->section->value }}">
                                        </form>
                                        {{ $entry->section->label() }}
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <input type="text"
                                               form="{{ $entryFormId }}"
                                               name="category_name"
                                               value="{{ $entry->category_name }}"
                                               required
                                               aria-label="Uraian {{ $entry->category_name }}"
                                               class="min-h-[36px] w-full min-w-[200px] rounded border border-line-strong bg-white px-2.5 py-1 text-sm text-ink focus:border-brand-green focus:outline-none">
                                    </td>
                                    <td class="px-3 py-2.5 text-right">
                                        <input type="number"
                                               form="{{ $entryFormId }}"
                                               name="budget_amount"
                                               min="0"
                                               value="{{ $entry->budget_amount }}"
                                               required
                                               aria-label="Anggaran {{ $entry->category_name }}"
                                               class="min-h-[36px] w-36 rounded border border-line-strong bg-white px-2.5 py-1 text-right font-semibold tabular-nums text-sm text-ink focus:border-brand-green focus:outline-none">
                                    </td>
                                    <td class="px-3 py-2.5 text-right">
                                        <input type="number"
                                               form="{{ $entryFormId }}"
                                               name="realized_amount"
                                               min="0"
                                               value="{{ $entry->realized_amount }}"
                                               required
                                               aria-label="Realisasi {{ $entry->category_name }}"
                                               class="min-h-[36px] w-36 rounded border border-line-strong bg-white px-2.5 py-1 text-right font-semibold tabular-nums text-sm text-ink focus:border-brand-green focus:outline-none">
                                    </td>
                                    <td class="px-3 py-2.5 text-right">
                                        <input type="number"
                                               form="{{ $entryFormId }}"
                                               name="sort_order"
                                               min="0"
                                               max="999"
                                               value="{{ $entry->sort_order }}"
                                               required
                                               aria-label="Urutan {{ $entry->category_name }}"
                                               class="min-h-[36px] w-16 rounded border border-line-strong bg-white px-2 py-1 text-right tabular-nums text-xs text-ink focus:border-brand-green focus:outline-none">
                                    </td>
                                    <td class="px-3 py-2.5 text-right whitespace-nowrap space-x-1">
                                        <x-ui.button type="submit" form="{{ $entryFormId }}" variant="secondary" size="sm">Simpan</x-ui.button>
                                        <form action="{{ route('admin.anggaran.entries.destroy', [$budget, $entry]) }}" method="POST" class="inline">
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
