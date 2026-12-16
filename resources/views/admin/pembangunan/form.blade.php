@extends('layouts.admin')

@section('page_title', $work->exists ? 'Kelola Kegiatan: '.$work->title : 'Tambah Kegiatan Pembangunan')
@section('back_url', route('admin.pembangunan.index'))
@section('back_label', 'Daftar Kegiatan')
@section('back_short_label', 'Kegiatan')

@if($work->exists)
    @section('header_badges')
        <x-ui.badge :tone="$work->work_status->badgeTone()">{{ $work->work_status->label() }}</x-ui.badge>
        <x-ui.badge :tone="$work->status->badgeTone()">{{ $work->status->label() }}</x-ui.badge>
    @endsection

    @if($work->status === \App\Enums\ContentStatus::Published)
        @section('header_actions')
            <x-ui.button :href="route('pembangunan.realisasi.show', $work->slug)" variant="secondary" size="sm" target="_blank">
                <x-ui.icon name="external-link" class="w-3.5 h-3.5" />
                <span class="hidden sm:inline">Lihat di Publik</span>
            </x-ui.button>
        @endsection
    @endif
@endif

@section('content')
@if($work->exists)
    <div class="flex flex-wrap items-center gap-2 md:hidden">
        <x-ui.badge :tone="$work->work_status->badgeTone()">{{ $work->work_status->label() }}</x-ui.badge>
        <x-ui.badge :tone="$work->status->badgeTone()">{{ $work->status->label() }}</x-ui.badge>
    </div>
@endif

@if($work->exists && $work->rejection_note)
    <x-ui.alert tone="danger" title="Catatan Revisi Editor">
        {{ $work->rejection_note }}
    </x-ui.alert>
@endif

<form action="{{ $work->exists ? route('admin.pembangunan.update', $work) : route('admin.pembangunan.store') }}"
      method="POST"
      enctype="multipart/form-data"
      class="rounded-lg border border-line bg-white p-6 space-y-5">
    @csrf
    @if($work->exists)
        @method('PUT')
    @endif

    <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
        <div class="md:col-span-6">
            <x-forms.input name="title" label="Nama Kegiatan / Proyek Pembangunan" :value="$work->title" required />
        </div>
        <div class="md:col-span-3">
            <x-forms.input name="fiscal_year" label="Tahun Anggaran" type="number" :value="$work->fiscal_year" required />
        </div>
        <div class="md:col-span-3">
            <label for="field_work_status" class="mb-1.5 block text-sm font-medium text-ink">Status Pelaksanaan <span class="text-semantic-danger-text">*</span></label>
            <select id="field_work_status" name="work_status" class="w-full min-h-[44px] rounded border border-line-strong bg-white px-3 text-sm text-ink">
                @foreach($workStatuses as $st)
                    <option value="{{ $st->value }}" @selected(old('work_status', $work->work_status?->value) === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <x-forms.input name="sector" label="Bidang Pembangunan" :value="$work->sector ?: 'Pelaksanaan Pembangunan Desa'" required />
        <x-forms.input name="funding_source" label="Sumber Dana" :value="$work->funding_source ?: 'Dana Desa (DD)'" required />
        <x-forms.input name="executor_name" label="Pelaksana Kegiatan (TPK)" :value="$work->executor_name ?: 'TPK Desa Satriamekar'" required />
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div>
            <label for="field_dusun" class="mb-1.5 block text-sm font-medium text-ink">Wilayah Dusun</label>
            <select id="field_dusun" name="administrative_unit_id" class="w-full min-h-[44px] rounded border border-line-strong bg-white px-3 text-sm text-ink">
                <option value="">Lintas Wilayah / Desa</option>
                @foreach($dusuns as $dusun)
                    <option value="{{ $dusun->id }}" @selected((int) old('administrative_unit_id', $work->administrative_unit_id) === $dusun->id)>{{ $dusun->unit_name }}</option>
                @endforeach
            </select>
        </div>
        <x-forms.input name="location_note" label="Lokasi Spesifik" :value="$work->location_note" required />
        <div>
            <label for="field_budget_report" class="mb-1.5 block text-sm font-medium text-ink">Tautkan Laporan APBDes (Opsional)</label>
            <select id="field_budget_report" name="budget_report_id" class="w-full min-h-[44px] rounded border border-line-strong bg-white px-3 text-sm text-ink">
                <option value="">Tidak ditautkan</option>
                @foreach($budgetReports as $br)
                    <option value="{{ $br->id }}" @selected((int) old('budget_report_id', $work->budget_report_id) === $br->id)>TA {{ $br->fiscal_year }} — {{ $br->title }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <x-forms.input name="budget_amount" label="Pagu Anggaran (Rp bulat)" type="number" :value="$work->budget_amount ?? 0" required />
        <x-forms.input name="realized_amount" label="Realisasi Serapan (Rp bulat)" type="number" :value="$work->realized_amount ?? 0" required />
        <x-forms.input name="physical_progress_pct" label="Progres Fisik (% 0-100)" type="number" min="0" max="100" :value="$work->physical_progress_pct ?? 0" required />
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <x-forms.input name="start_date" label="Tanggal Mulai" type="date" :value="$work->start_date?->format('Y-m-d')" />
        <x-forms.input name="target_end_date" label="Target Selesai" type="date" :value="$work->target_end_date?->format('Y-m-d')" />
        <x-forms.input name="completed_date" label="Tanggal Rampung (Jika 100%)" type="date" :value="$work->completed_date?->format('Y-m-d')" />
    </div>

    <x-forms.textarea name="description" label="Deskripsi &amp; Sasaran Manfaat" rows="4" :value="$work->description" />

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div>
            <label for="before_media" class="mb-1.5 block text-sm font-medium text-ink">Foto Kondisi Awal / Sebelum (Opsional)</label>
            <input id="before_media" type="file" name="before_media" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-ink-muted">
            @if($work->beforeMedia?->publicUrl())
                <img src="{{ $work->beforeMedia->publicUrl() }}" alt="Foto Sebelum" class="mt-2 h-24 rounded border border-line object-cover">
            @endif
        </div>
        <div>
            <label for="after_media" class="mb-1.5 block text-sm font-medium text-ink">Foto Progres / Hasil Sesudah (Opsional)</label>
            <input id="after_media" type="file" name="after_media" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-ink-muted">
            @if($work->afterMedia?->publicUrl())
                <img src="{{ $work->afterMedia->publicUrl() }}" alt="Foto Sesudah" class="mt-2 h-24 rounded border border-line object-cover">
            @endif
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-line pt-4">
        <button type="submit" name="workflow_action" value="draft" class="min-h-[44px] rounded border border-line-strong bg-white px-4 py-2 text-sm font-medium text-ink hover:bg-surface-alt">
            Simpan Draft
        </button>
        <button type="submit" name="workflow_action" value="pending_review" class="min-h-[44px] rounded border border-brand-green bg-brand-mist px-4 py-2 text-sm font-semibold text-brand-forest hover:bg-brand-green hover:text-white">
            Ajukan Review Editor
        </button>
        @can('works.publish')
            <button type="submit" name="workflow_action" value="publish" class="min-h-[44px] rounded bg-brand-forest px-5 py-2 text-sm font-semibold text-white hover:bg-brand-green">
                Terbitkan ke Publik
            </button>
        @endcan
    </div>
</form>

@if($work->exists)
    {{-- Panel Persetujuan Editor --}}
    @if(auth('admin')->user()?->hasAnyPermission(['works.review', 'works.publish']))
        <div class="rounded-lg border border-line bg-white p-6 space-y-4">
            <h2 class="font-heading text-base font-bold text-ink">Panel Pemeriksaan &amp; Publikasi Editor</h2>
            <form action="{{ route('admin.pembangunan.review', $work) }}" method="POST" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <div class="flex-1">
                    <label for="review_note" class="mb-1 block text-xs font-medium text-ink-muted">Catatan Review / Alasan Penolakan (wajib jika ditolak)</label>
                    <input id="review_note" type="text" name="note" value="{{ old('note') }}" class="w-full min-h-[40px] rounded border border-line-strong bg-white px-3 text-sm text-ink">
                </div>
                <div class="flex flex-wrap gap-2">
                    @can('works.publish')
                        <button type="submit" name="decision" value="approve" class="min-h-[40px] rounded bg-brand-forest px-4 text-xs font-semibold text-white hover:bg-brand-green">Setujui &amp; Terbitkan</button>
                    @endcan
                    <button type="submit" name="decision" value="reject" class="min-h-[40px] rounded border border-semantic-danger-text bg-white px-4 text-xs font-semibold text-semantic-danger-text hover:bg-red-50">Tolak / Revisi</button>
                    @can('works.publish')
                        <button type="submit" name="decision" value="archive" class="min-h-[40px] rounded border border-line-strong bg-surface-alt px-4 text-xs font-semibold text-ink-muted">Arsipkan</button>
                    @endcan
                </div>
            </form>
        </div>
    @endif

    {{-- Catat & Kelola Log Progres Lapangan --}}
    <div class="rounded-lg border border-line bg-white p-6 space-y-5">
        <h2 class="font-heading text-base font-bold text-ink">Log Progres Lapangan</h2>

        @if(auth('admin')->user()?->hasAnyPermission(['works.create', 'works.update', 'works.publish']))
            <form action="{{ route('admin.pembangunan.updates.store', $work) }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 gap-3 rounded-md border border-line bg-surface-alt p-4 md:grid-cols-12">
                @csrf
                <div class="md:col-span-2">
                    <label for="upd_date" class="mb-1 block text-xs font-medium text-ink-muted">Tanggal</label>
                    <input id="upd_date" type="date" name="report_date" value="{{ date('Y-m-d') }}" required class="w-full min-h-[40px] rounded border border-line-strong bg-white px-2.5 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label for="upd_pct" class="mb-1 block text-xs font-medium text-ink-muted">Capaian (%)</label>
                    <input id="upd_pct" type="number" min="0" max="100" name="progress_pct" value="{{ $work->physical_progress_pct }}" required class="w-full min-h-[40px] rounded border border-line-strong bg-white px-2.5 text-sm">
                </div>
                <div class="md:col-span-3">
                    <label for="upd_spent" class="mb-1 block text-xs font-medium text-ink-muted">Serapan Kumulatif (Rp)</label>
                    <input id="upd_spent" type="number" min="0" name="spent_amount" value="{{ $work->realized_amount }}" required class="w-full min-h-[40px] rounded border border-line-strong bg-white px-2.5 text-sm">
                </div>
                <div class="md:col-span-5">
                    <label for="upd_summary" class="mb-1 block text-xs font-medium text-ink-muted">Ringkasan Pekerjaan Lapangan</label>
                    <input id="upd_summary" type="text" name="summary" placeholder="Contoh: Pengecoran tahap 2 sepanjang 150 meter selesai..." required class="w-full min-h-[40px] rounded border border-line-strong bg-white px-3 text-sm">
                </div>
                <div class="md:col-span-9">
                    <input type="file" name="photo_media" accept="image/jpeg,image/png,image/webp" class="text-xs text-ink-muted">
                </div>
                <div class="md:col-span-3 flex justify-end">
                    <x-ui.button type="submit" variant="primary" size="sm" class="w-full">Catat Progres</x-ui.button>
                </div>
            </form>
        @endif

        @if($work->updates->isNotEmpty())
            <div class="divide-y divide-line border border-line rounded-md">
                @foreach($work->updates as $upd)
                    <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="font-semibold text-brand-forest tabular-nums">{{ $upd->report_date->translatedFormat('d M Y') }}</span>
                                <span class="rounded bg-brand-mist px-2 py-0.5 font-bold text-ink tabular-nums">{{ $upd->progress_pct }}%</span>
                                <span class="text-ink-muted tabular-nums">Serapan: {{ \App\Models\BudgetReport::formatFullIdr($upd->spent_amount) }}</span>
                            </div>
                            <p class="mt-1 text-sm text-ink">{{ $upd->summary }}</p>
                        </div>
                        @if(auth('admin')->user()?->hasAnyPermission(['works.update', 'works.publish']))
                            <form action="{{ route('admin.pembangunan.updates.destroy', [$work, $upd]) }}" method="POST" @submit="if (! confirm('Hapus catatan progres ini?')) $event.preventDefault()">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded border border-semantic-danger-text/40 px-3 py-1.5 text-xs font-semibold text-semantic-danger-text hover:bg-red-50">Hapus</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-ink-muted">Belum ada catatan progres lapangan.</p>
        @endif
    </div>
@endif
@endsection
