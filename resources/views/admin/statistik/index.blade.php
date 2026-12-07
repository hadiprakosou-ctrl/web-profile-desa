@extends('layouts.admin')

@section('page_title', 'Statistik Kependudukan Agregat')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <p class="text-sm text-ink-muted">Kelola snapshot statistik agregat antarperiode tanpa menimpa histori lama.</p>
    @can('statistics.create')
        <x-ui.button :href="route('admin.statistik.create')" variant="primary">
            <x-ui.icon name="plus" class="w-4 h-4" />
            <span>Buat Snapshot Baru</span>
        </x-ui.button>
    @endcan
</div>

<div class="overflow-hidden rounded-lg border border-line bg-white">
    @if($snapshots->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-5 py-3.5 border-b border-line">Periode</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Penduduk / KK</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Rincian</th>
                        <th class="px-5 py-3.5 border-b border-line">Status</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($snapshots as $snap)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $snap->periodLabel() }}</p>
                                <p class="text-xs text-ink-muted">{{ $snap->source_note }}</p>
                                @if($snap->rejection_note)
                                    <p class="mt-1 text-xs text-semantic-danger-text">Catatan revisi: {{ $snap->rejection_note }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right tabular-nums">
                                <p class="font-semibold text-ink">{{ $snap->population_total !== null ? number_format($snap->population_total, 0, ',', '.') : 'Belum tersedia' }} jiwa</p>
                                <p class="text-xs text-ink-muted">{{ $snap->household_total !== null ? number_format($snap->household_total, 0, ',', '.') : 'Belum tersedia' }} KK</p>
                            </td>
                            <td class="px-5 py-4 text-right tabular-nums text-ink">{{ $snap->breakdowns_count }} baris</td>
                            <td class="px-5 py-4">
                                <x-ui.badge :tone="$snap->status->badgeTone()" :icon="$snap->status->icon()">
                                    {{ $snap->status->label() }}
                                </x-ui.badge>
                                @if($snap->small_cell_breakdowns_count > 0)
                                    <p class="mt-1 text-xs font-medium text-amber-800">Telaah privasi: {{ $snap->small_cell_breakdowns_count }} sel kecil</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right space-x-1.5 whitespace-nowrap">
                                @if(auth('admin')->user()->hasAnyPermission(['statistics.update', 'statistics.publish']))
                                    <x-ui.button :href="route('admin.statistik.edit', $snap)" variant="neutral" size="sm">Kelola</x-ui.button>
                                @endif
                                @can('statistics.publish')
                                    @if($snap->status !== \App\Enums\ContentStatus::Published)
                                        <form action="{{ route('admin.statistik.review', $snap) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="decision" value="approve">
                                            @if($snap->small_cell_breakdowns_count > 0)
                                                <label class="mr-2 inline-flex items-center gap-1.5 text-xs text-ink-muted">
                                                    <input type="checkbox" name="privacy_review_confirmed" value="1" required class="h-4 w-4 rounded border-line-strong text-brand-green">
                                                    Telaah privasi
                                                </label>
                                            @endif
                                            <x-ui.button type="submit" variant="primary" size="sm">Terbitkan</x-ui.button>
                                        </form>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 pb-5"><x-ui.pagination :paginator="$snapshots" /></div>
    @else
        <div class="p-6"><x-ui.empty-state icon="bar-chart-3" title="Belum Ada Snapshot Statistik" description="Tambahkan snapshot manual atau gunakan modul Impor Excel/CSV." /></div>
    @endif
</div>
@endsection
