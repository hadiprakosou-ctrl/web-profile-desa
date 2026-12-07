@extends('layouts.admin')

@section('page_title', 'Video Desa')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <p class="text-sm text-ink-muted">Kelola tautan video resmi YouTube desa (otomatis disematkan via <code>youtube-nocookie.com</code>).</p>
    <x-ui.button :href="route('admin.video.create')" variant="primary">
        <x-ui.icon name="plus" class="w-4 h-4" />
        <span>Tambah Video Desa</span>
    </x-ui.button>
</div>

<div class="overflow-hidden rounded-lg border border-line bg-white">
    @if($videos->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-5 py-3.5 border-b border-line">Judul &amp; Embed ID</th>
                        <th class="px-5 py-3.5 border-b border-line">Durasi</th>
                        <th class="px-5 py-3.5 border-b border-line">Status</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($videos as $video)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $video->title }}</p>
                                <p class="text-xs font-mono text-ink-muted">YouTube ID: {{ $video->embed_id }}</p>
                            </td>
                            <td class="px-5 py-4 text-xs tabular-nums text-ink">{{ $video->formattedDuration() ?: 'Belum tersedia' }}</td>
                            <td class="px-5 py-4"><x-ui.badge :tone="$video->status->badgeTone()">{{ $video->status->label() }}</x-ui.badge></td>
                            <td class="px-5 py-4 text-right space-x-1.5">
                                <x-ui.button :href="route('admin.video.edit', $video)" variant="neutral" size="sm">Edit</x-ui.button>
                                <form action="{{ route('admin.video.destroy', $video) }}" method="POST" class="inline">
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
        <div class="px-5 pb-5"><x-ui.pagination :paginator="$videos" /></div>
    @else
        <div class="p-6"><x-ui.empty-state icon="eye" title="Belum Ada Video Desa" description="Tambahkan tautan video YouTube resmi desa untuk ditampilkan pada halaman Video Desa." /></div>
    @endif
</div>
@endsection
