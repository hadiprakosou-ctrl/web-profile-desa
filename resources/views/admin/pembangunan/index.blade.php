@extends('layouts.admin')

@section('page_title', 'Monitoring Realisasi Pembangunan Desa')

@section('content')
@unless(\App\Models\SiteSetting::isEnabled('module_development_enabled', false))
    <x-ui.alert tone="warning" title="Modul Publik Pembangunan Sedang Dinonaktifkan">
        Halaman publik <code>/pembangunan-desa</code> dan <code>/pembangunan-desa/realisasi</code> sedang dinonaktifkan di Pengaturan Website. Anda tetap dapat menyiapkan data kegiatan dan progres di sini.
    </x-ui.alert>
@endunless

<div class="flex flex-wrap items-center justify-between gap-4">
    <p class="text-sm text-ink-muted">Kelola daftar proyek/kegiatan pembangunan desa, target anggaran, serta log progres fisik lapangan.</p>
    @can('works.create')
        <x-ui.button :href="route('admin.pembangunan.create')" variant="primary">
            <x-ui.icon name="plus" class="w-4 h-4" />
            <span>Tambah Kegiatan</span>
        </x-ui.button>
    @endcan
</div>

<div class="overflow-hidden rounded-lg border border-line bg-white">
    @if($works->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-5 py-3.5 border-b border-line">Kegiatan &amp; Lokasi</th>
                        <th class="px-5 py-3.5 border-b border-line">Progres Fisik</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Realisasi / Pagu</th>
                        <th class="px-5 py-3.5 border-b border-line">Status Konten</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($works as $work)
                        <tr>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2">
                                    <x-ui.badge :tone="$work->work_status->badgeTone()">{{ $work->work_status->label() }}</x-ui.badge>
                                    <span class="text-xs font-semibold text-ink-muted tabular-nums">TA {{ $work->fiscal_year }}</span>
                                </div>
                                <p class="mt-1 font-semibold text-ink">{{ $work->title }}</p>
                                <p class="text-xs text-ink-muted">{{ $work->administrativeUnit?->unit_name ?? 'Lintas Wilayah' }} &bull; {{ $work->location_note }} &bull; {{ $work->updates_count }} log progres</p>
                            </td>
                            <td class="px-5 py-4 w-44">
                                <div class="flex items-center justify-between text-xs mb-1">
                                    <span class="font-semibold text-ink tabular-nums">{{ $work->physical_progress_pct }}%</span>
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-surface-alt">
                                    <div class="h-full rounded-full bg-brand-forest" style="width: {{ min(100, $work->physical_progress_pct) }}%"></div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-right tabular-nums">
                                <p class="font-semibold text-ink">{{ \App\Models\BudgetReport::formatCompactIdr($work->realized_amount) }}</p>
                                <p class="text-xs text-ink-muted">Pagu {{ \App\Models\BudgetReport::formatCompactIdr($work->budget_amount) }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <x-ui.badge :tone="$work->status->badgeTone()">{{ $work->status->label() }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <x-ui.button :href="route('admin.pembangunan.edit', $work)" variant="secondary" size="sm">Kelola</x-ui.button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-line">
            <x-ui.pagination :paginator="$works" />
        </div>
    @else
        <div class="p-6">
            <x-ui.empty-state icon="building" title="Belum Ada Kegiatan Pembangunan" description="Tambahkan kegiatan fisik atau pemberdayaan desa agar realisasi dan progres lapangan dapat dipantau." />
        </div>
    @endif
</div>
@endsection
