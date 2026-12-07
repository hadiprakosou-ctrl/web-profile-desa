@extends('layouts.admin')

@section('page_title', 'Galeri Foto & Album Kegiatan')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <p class="text-sm text-ink-muted">Kelola album dokumentasi foto kegiatan desa beserta alt text aksesibilitas.</p>
    <x-ui.button :href="route('admin.galeri.create')" variant="primary">
        <x-ui.icon name="plus" class="w-4 h-4" />
        <span>Buat Album Galeri</span>
    </x-ui.button>
</div>

<div class="overflow-hidden rounded-lg border border-line bg-white">
    @if($albums->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-5 py-3.5 border-b border-line">Judul Album</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Jumlah Foto</th>
                        <th class="px-5 py-3.5 border-b border-line">Status</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($albums as $album)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $album->title }}</p>
                                <p class="text-xs text-ink-muted">{{ $album->category ?: 'Umum' }} &bull; {{ $album->event_date?->format('d/m/Y') ?? 'Tanpa tanggal' }}</p>
                            </td>
                            <td class="px-5 py-4 text-right tabular-nums">{{ $album->items_count }} foto</td>
                            <td class="px-5 py-4">
                                <x-ui.badge :tone="$album->status->badgeTone()">{{ $album->status->label() }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-4 text-right space-x-1.5 whitespace-nowrap">
                                <x-ui.button :href="route('admin.galeri.edit', $album)" variant="neutral" size="sm">Kelola Foto</x-ui.button>
                                <form action="{{ route('admin.galeri.destroy', $album) }}" method="POST" class="inline">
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
        <div class="px-5 pb-5"><x-ui.pagination :paginator="$albums" /></div>
    @else
        <div class="p-6"><x-ui.empty-state icon="image" title="Belum Ada Album Galeri" description="Buat album dokumentasi untuk mulai mengunggah foto kegiatan desa." /></div>
    @endif
</div>
@endsection
