@extends('layouts.admin')

@section('page_title', 'Potensi Desa')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <p class="text-sm text-ink-muted">Kelola potensi wisata, budaya, pertanian, peternakan, dan kerajinan desa.</p>
    <x-ui.button :href="route('admin.potensi.create')" variant="primary">
        <x-ui.icon name="plus" class="w-4 h-4" />
        <span>Tambah Potensi Desa</span>
    </x-ui.button>
</div>

<div class="overflow-hidden rounded-lg border border-line bg-white">
    @if($potentials->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-5 py-3.5 border-b border-line">Judul &amp; Kategori</th>
                        <th class="px-5 py-3.5 border-b border-line">Lokasi</th>
                        <th class="px-5 py-3.5 border-b border-line">Status</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($potentials as $potential)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $potential->title }}</p>
                                <p class="text-xs text-brand-forest">{{ $potential->category?->name }}</p>
                            </td>
                            <td class="px-5 py-4 text-ink-muted">{{ $potential->location ?: ($potential->administrativeUnit?->unit_name ?? 'Belum tersedia') }}</td>
                            <td class="px-5 py-4">
                                <x-ui.badge :tone="$potential->status->badgeTone()">{{ $potential->status->label() }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-4 text-right space-x-1.5 whitespace-nowrap">
                                <x-ui.button :href="route('admin.potensi.edit', $potential)" variant="neutral" size="sm">Edit</x-ui.button>
                                <form action="{{ route('admin.potensi.destroy', $potential) }}" method="POST" class="inline">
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
        <div class="px-5 pb-5"><x-ui.pagination :paginator="$potentials" /></div>
    @else
        <div class="p-6"><x-ui.empty-state icon="compass" title="Belum Ada Data Potensi" description="Tambahkan potensi desa atau gunakan modul Impor Excel/CSV." /></div>
    @endif
</div>
@endsection
