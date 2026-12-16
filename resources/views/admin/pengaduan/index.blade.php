@extends('layouts.admin')

@section('page_title', 'Pengaduan Masyarakat')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-line bg-white p-4">
            <p class="text-xs text-ink-muted">Total Pengaduan Masuk</p>
            <p class="mt-1 font-heading text-2xl font-bold text-ink tabular-nums">{{ number_format($summaryCounts['all'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-lg border border-line bg-white p-4">
            <p class="text-xs text-ink-muted">Baru Diterima (Belum Diverifikasi)</p>
            <p class="mt-1 font-heading text-2xl font-bold text-semantic-info-text tabular-nums">{{ number_format($summaryCounts['submitted'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-lg border border-line bg-white p-4">
            <p class="text-xs text-ink-muted">Diverifikasi / Ditindaklanjuti</p>
            <p class="mt-1 font-heading text-2xl font-bold text-brand-forest tabular-nums">{{ number_format($summaryCounts['in_progress'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-lg border border-line bg-white p-4">
            <p class="text-xs text-ink-muted">Selesai Ditangani</p>
            <p class="mt-1 font-heading text-2xl font-bold text-brand-green tabular-nums">{{ number_format($summaryCounts['resolved'], 0, ',', '.') }}</p>
        </div>
    </div>

    <form action="{{ route('admin.pengaduan.index') }}" method="GET" class="rounded-lg border border-line bg-white p-4">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-12 items-end">
            <div class="md:col-span-4">
                <label for="filter_q" class="mb-1 block text-xs font-medium text-ink">Cari Tiket / Judul / Pelapor</label>
                <input id="filter_q" type="text" name="q" value="{{ $search }}" placeholder="ADU-2026-... / kata kunci"
                       class="min-h-[40px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink">
            </div>
            <div class="md:col-span-3">
                <label for="filter_category" class="mb-1 block text-xs font-medium text-ink">Kategori</label>
                <select id="filter_category" name="category" class="min-h-[40px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->value }}" @selected($categoryFilter === $category->value)>{{ $category->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3">
                <label for="filter_status" class="mb-1 block text-xs font-medium text-ink">Status</label>
                <select id="filter_status" name="status" class="min-h-[40px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink">
                    <option value="">Semua Status</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2 flex gap-2">
                <x-ui.button type="submit" variant="primary" size="md" class="w-full">Terapkan</x-ui.button>
            </div>
        </div>
    </form>

    <div class="overflow-hidden rounded-lg border border-line bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line text-sm">
                <thead class="bg-surface-alt text-left text-xs font-semibold uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th class="px-4 py-3">Tiket &amp; Tanggal</th>
                        <th class="px-4 py-3">Laporan &amp; Kategori</th>
                        <th class="px-4 py-3">Pelapor</th>
                        <th class="px-4 py-3">Status &amp; Prioritas</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-white">
                    @forelse($complaints as $complaint)
                        <tr class="hover:bg-surface-alt/60">
                            <td class="px-4 py-3 align-top">
                                <p class="font-mono text-xs font-semibold text-brand-forest">{{ $complaint->ticket_code }}</p>
                                <p class="mt-0.5 text-xs text-ink-muted tabular-nums">{{ $complaint->submitted_at?->translatedFormat('d M Y H:i') }}</p>
                            </td>
                            <td class="px-4 py-3 align-top">
                                <p class="font-semibold text-ink">{{ $complaint->title }}</p>
                                <p class="mt-0.5 text-xs text-ink-muted">
                                    {{ $complaint->category->label() }}
                                    @if($complaint->administrativeUnit)
                                        &bull; {{ $complaint->administrativeUnit->unit_name }}
                                    @endif
                                </p>
                            </td>
                            <td class="px-4 py-3 align-top text-xs">
                                <p class="font-medium text-ink">
                                    {{ $complaint->reporter_name }}
                                    @if($complaint->is_anonymous)
                                        <span class="text-ink-muted">(Anonim di publik)</span>
                                    @endif
                                </p>
                                <p class="font-mono text-ink-muted">{{ $complaint->maskedPhone() }}</p>
                            </td>
                            <td class="px-4 py-3 align-top space-y-1">
                                <x-ui.badge :tone="$complaint->status->badgeTone()" :icon="$complaint->status->icon()">
                                    {{ $complaint->status->label() }}
                                </x-ui.badge>
                                <div>
                                    <x-ui.badge :tone="$complaint->priority->badgeTone()">
                                        {{ $complaint->priority->label() }}
                                    </x-ui.badge>
                                    @if($complaint->is_public_summary)
                                        <span class="ml-1 inline-block rounded bg-brand-mist px-1.5 py-0.5 text-[10px] font-semibold text-brand-forest">Publik</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 align-top text-right">
                                <x-ui.button :href="route('admin.pengaduan.show', $complaint)" variant="secondary" size="sm">
                                    Proses
                                </x-ui.button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-ink-muted">
                                Belum ada data pengaduan masyarakat pada filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($complaints->hasPages())
            <div class="border-t border-line px-4 py-3">
                {{ $complaints->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
