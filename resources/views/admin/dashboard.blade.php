@extends('layouts.admin')

@section('page_title', 'Dashboard Overview')

@section('content')
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-lg border border-line bg-white p-5">
        <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Berita Terbit</p>
        <p class="mt-2 font-heading text-2xl font-bold text-ink tabular-nums">{{ $counts['news_published'] }}</p>
        <p class="mt-1 text-xs text-ink-muted tabular-nums">{{ $counts['news_pending'] }} menunggu review</p>
    </div>

    <div class="rounded-lg border border-line bg-white p-5">
        <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Pengumuman Aktif</p>
        <p class="mt-2 font-heading text-2xl font-bold text-ink tabular-nums">{{ $counts['announcements_active'] }}</p>
        <p class="mt-1 text-xs text-ink-muted">Ditampilkan di website publik</p>
    </div>

    <div class="rounded-lg border border-line bg-white p-5">
        <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Agenda Akan Datang</p>
        <p class="mt-2 font-heading text-2xl font-bold text-ink tabular-nums">{{ $counts['events_upcoming'] }}</p>
        <p class="mt-1 text-xs text-ink-muted">Terjadwal &amp; terbit</p>
    </div>

    <div class="rounded-lg border border-line bg-white p-5">
        <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Perangkat Desa Aktif</p>
        <p class="mt-2 font-heading text-2xl font-bold text-ink tabular-nums">{{ $counts['officials'] }}</p>
        <p class="mt-1 text-xs text-ink-muted tabular-nums">{{ $counts['contact_messages_unread'] }} pesan belum dibaca</p>
    </div>
</div>

<section class="rounded-lg border border-line bg-white">
    <div class="flex items-center justify-between border-b border-line px-5 py-4">
        <h2 class="font-heading text-base font-bold text-ink">Aktivitas Audit Terbaru</h2>
        <span class="text-xs text-ink-muted">Catatan append-only</span>
    </div>

    @if($recentAuditLogs->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-5 py-3 border-b border-line">Waktu</th>
                        <th class="px-5 py-3 border-b border-line">Pelaku</th>
                        <th class="px-5 py-3 border-b border-line">Aksi</th>
                        <th class="px-5 py-3 border-b border-line">Ringkasan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($recentAuditLogs as $log)
                        <tr class="hover:bg-surface-alt/60">
                            <td class="px-5 py-3 text-xs text-ink-muted tabular-nums whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3 font-medium text-ink whitespace-nowrap">{{ $log->actor?->name ?? 'Sistem' }}</td>
                            <td class="px-5 py-3">
                                <span class="rounded bg-surface-alt px-2 py-0.5 text-xs font-mono text-ink">{{ $log->action }}</span>
                            </td>
                            <td class="px-5 py-3 text-ink">{{ $log->summary }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="p-6 text-center text-sm text-ink-muted">Belum ada catatan aktivitas sistem.</div>
    @endif
</section>
@endsection
