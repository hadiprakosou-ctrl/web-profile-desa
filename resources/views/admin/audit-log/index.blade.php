@extends('layouts.admin')

@section('page_title', 'Audit Log Sistem (Append-Only)')

@section('content')
<form action="{{ route('admin.audit-log.index') }}" method="GET" class="rounded-lg border border-line bg-white p-4 grid grid-cols-1 gap-3 sm:grid-cols-4">
    <select name="user_id" class="min-h-[42px] rounded border border-line-strong bg-white px-3 text-sm">
        <option value="">Semua Admin</option>
        @foreach($users as $user)
            <option value="{{ $user->id }}" @selected($userId == $user->id)>{{ $user->name }} ({{ $user->username }})</option>
        @endforeach
    </select>

    <select name="action" class="min-h-[42px] rounded border border-line-strong bg-white px-3 text-sm">
        <option value="">Semua Aksi</option>
        @foreach($actions as $act)
            <option value="{{ $act }}" @selected($action === $act)>{{ $act }}</option>
        @endforeach
    </select>

    <input type="text" name="entity_type" value="{{ $entityType }}" placeholder="Filter entitas (misal: news_posts)" class="min-h-[42px] rounded border border-line-strong bg-white px-3 text-sm">

    <x-ui.button type="submit" variant="primary">Filter Log</x-ui.button>
</form>

<div class="overflow-hidden rounded-lg border border-line bg-white">
    @if($logs->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 border-b border-line">Waktu</th>
                        <th class="px-4 py-3 border-b border-line">Pelaku</th>
                        <th class="px-4 py-3 border-b border-line">Aksi &amp; Entitas</th>
                        <th class="px-4 py-3 border-b border-line">Ringkasan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($logs as $log)
                        <tr>
                            <td class="px-4 py-3 text-xs tabular-nums text-ink-muted whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="px-4 py-3 text-xs font-medium text-ink whitespace-nowrap">{{ $log->actor?->name ?? 'Sistem' }}</td>
                            <td class="px-4 py-3 text-xs">
                                <span class="rounded bg-surface-alt px-2 py-0.5 font-mono font-semibold text-ink">{{ $log->action }}</span>
                                <span class="block mt-0.5 font-mono text-[11px] text-ink-muted">{{ $log->entity_type }}{{ $log->entity_id ? '#'.$log->entity_id : '' }}</span>
                            </td>
                            <td class="px-4 py-3 text-xs text-ink">{{ $log->summary }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-4 pb-4"><x-ui.pagination :paginator="$logs" /></div>
    @else
        <div class="p-6"><x-ui.empty-state icon="file-text" title="Tidak Ada Catatan Log" description="Belum ada catatan log sesuai filter yang dipilih." /></div>
    @endif
</div>
@endsection
