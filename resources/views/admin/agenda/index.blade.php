@extends('layouts.admin')

@section('page_title', 'Agenda Kegiatan Desa')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.agenda.index') }}" class="rounded border px-3 py-1.5 text-sm {{ $status === '' ? 'border-brand-green bg-brand-mist font-semibold text-brand-forest' : 'border-line bg-white text-ink' }}">Semua</a>
        <a href="{{ route('admin.agenda.index', ['status' => 'published']) }}" class="rounded border px-3 py-1.5 text-sm {{ $status === 'published' ? 'border-brand-green bg-brand-mist font-semibold text-brand-forest' : 'border-line bg-white text-ink' }}">Terbit</a>
        <a href="{{ route('admin.agenda.index', ['status' => 'draft']) }}" class="rounded border px-3 py-1.5 text-sm {{ $status === 'draft' ? 'border-brand-green bg-brand-mist font-semibold text-brand-forest' : 'border-line bg-white text-ink' }}">Draft</a>
    </div>

    <x-ui.button :href="route('admin.agenda.create')" variant="primary">
        <x-ui.icon name="plus" class="w-4 h-4" />
        <span>Tambah Agenda</span>
    </x-ui.button>
</div>

<div class="overflow-hidden rounded-lg border border-line bg-white">
    @if($events->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-5 py-3.5 border-b border-line">Kegiatan &amp; Lokasi</th>
                        <th class="px-5 py-3.5 border-b border-line">Waktu Mulai</th>
                        <th class="px-5 py-3.5 border-b border-line">Status Acara</th>
                        <th class="px-5 py-3.5 border-b border-line">Publikasi</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($events as $event)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $event->title }}</p>
                                <p class="text-xs text-ink-muted">{{ $event->location ?: 'Lokasi belum diisi' }}</p>
                            </td>
                            <td class="px-5 py-4 text-xs text-ink tabular-nums">{{ $event->starts_at->format('d/m/Y H:i') }} WIB</td>
                            <td class="px-5 py-4">
                                <x-ui.badge :tone="$event->event_status->badgeTone()" :icon="$event->event_status->icon()">
                                    {{ $event->event_status->label() }}
                                </x-ui.badge>
                            </td>
                            <td class="px-5 py-4">
                                <x-ui.badge :tone="$event->publish_status->badgeTone()">{{ $event->publish_status->label() }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-4 text-right space-x-1.5 whitespace-nowrap">
                                <x-ui.button :href="route('admin.agenda.edit', $event)" variant="neutral" size="sm">Edit</x-ui.button>
                                <form action="{{ route('admin.agenda.destroy', $event) }}" method="POST" class="inline">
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
        <div class="px-5 pb-5"><x-ui.pagination :paginator="$events" /></div>
    @else
        <div class="p-6"><x-ui.empty-state icon="calendar" title="Belum Ada Agenda Kegiatan" description="Tambahkan jadwal kegiatan resmi desa." /></div>
    @endif
</div>
@endsection
