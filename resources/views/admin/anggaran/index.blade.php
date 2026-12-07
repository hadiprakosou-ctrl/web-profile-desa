@extends('layouts.admin')

@section('page_title', 'Transparansi Penggunaan Anggaran (APBDes)')

@section('content')
@unless(\App\Models\SiteSetting::isEnabled('module_apbdes_enabled', false))
    <x-ui.alert tone="warning" title="Modul Publik APBDes Sedang Dinonaktifkan">
        Sesuai pengaturan website, halaman publik <code>/pembangunan-desa/anggaran</code> sedang disembunyikan dari masyarakat. Anda tetap dapat menyusun dan meninjau draf APBDes di sini sebelum mengaktifkannya kembali melalui menu Pengaturan Website.
    </x-ui.alert>
@endunless

<div class="flex flex-wrap items-center justify-between gap-4">
    <p class="text-sm text-ink-muted">Kelola ringkasan APBDes, sumber pendapatan, belanja per bidang, dan realisasi anggaran per tahun anggaran.</p>
    @can('budgets.create')
        <x-ui.button :href="route('admin.anggaran.create')" variant="primary">
            <x-ui.icon name="plus" class="w-4 h-4" />
            <span>Buat Laporan APBDes</span>
        </x-ui.button>
    @endcan
</div>

<div class="overflow-hidden rounded-lg border border-line bg-white">
    @if($reports->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-5 py-3.5 border-b border-line">Tahun &amp; Sumber</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Pendapatan / Belanja</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Pos Rincian</th>
                        <th class="px-5 py-3.5 border-b border-line">Status</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($reports as $report)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $report->title }} (TA {{ $report->fiscal_year }})</p>
                                <p class="text-xs text-ink-muted">{{ $report->source_note }}</p>
                                @if($report->rejection_note)
                                    <p class="mt-1 text-xs text-semantic-danger-text">Catatan revisi: {{ $report->rejection_note }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right tabular-nums">
                                <p class="font-semibold text-ink">{{ \App\Models\BudgetReport::formatCompactIdr($report->totalBudget(\App\Enums\BudgetSection::Revenue)) }}</p>
                                <p class="text-xs text-ink-muted">Belanja: {{ \App\Models\BudgetReport::formatCompactIdr($report->totalBudget(\App\Enums\BudgetSection::Expenditure)) }}</p>
                            </td>
                            <td class="px-5 py-4 text-right tabular-nums text-ink">{{ $report->entries_count }} pos</td>
                            <td class="px-5 py-4">
                                <x-ui.badge :tone="$report->status->badgeTone()" :icon="$report->status->icon()">
                                    {{ $report->status->label() }}
                                </x-ui.badge>
                            </td>
                            <td class="px-5 py-4 text-right space-x-1.5 whitespace-nowrap">
                                @if(auth('admin')->user()->hasAnyPermission(['budgets.update', 'budgets.publish']))
                                    <x-ui.button :href="route('admin.anggaran.edit', $report)" variant="neutral" size="sm">Kelola</x-ui.button>
                                @endif
                                @can('budgets.publish')
                                    @if($report->status !== \App\Enums\ContentStatus::Published)
                                        <form action="{{ route('admin.anggaran.review', $report) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="decision" value="approve">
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
        <div class="px-5 pb-5"><x-ui.pagination :paginator="$reports" /></div>
    @else
        <div class="p-6">
            <x-ui.empty-state icon="bar-chart-3" title="Belum Ada Laporan APBDes" description="Klik Buat Laporan APBDes untuk mulai mengisi rincian anggaran desa." />
        </div>
    @endif
</div>
@endsection
