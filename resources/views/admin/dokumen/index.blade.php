@extends('layouts.admin')

@section('page_title', 'Dokumen Publik (Private Storage)')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <p class="text-sm text-ink-muted">Seluruh file disimpan di <code>private storage</code>. Hanya dokumen berstatus <strong>Terbit</strong> dan visibilitas <strong>Publik</strong> yang dapat diunduh warga.</p>
    @can('documents.upload')
        <x-ui.button :href="route('admin.dokumen.create')" variant="primary">
            <x-ui.icon name="plus" class="w-4 h-4" />
            <span>Unggah Dokumen Baru</span>
        </x-ui.button>
    @endcan
</div>

<div class="overflow-hidden rounded-lg border border-line bg-white">
    @if($documents->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-5 py-3.5 border-b border-line">Dokumen &amp; Kategori</th>
                        <th class="px-5 py-3.5 border-b border-line">Visibilitas &amp; Unduhan</th>
                        <th class="px-5 py-3.5 border-b border-line">Status</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($documents as $doc)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $doc->title }}</p>
                                <p class="text-xs text-ink-muted">
                                    {{ $doc->category?->name }} &bull; Tahun {{ $doc->document_year }} &bull; {{ $doc->fileExtensionLabel() }} ({{ $doc->mediaAsset?->humanSize() }})
                                </p>
                                @if($doc->rejection_note)
                                    <p class="mt-1 text-xs text-semantic-danger-text">Catatan revisi: {{ $doc->rejection_note }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-xs">
                                <x-ui.badge :tone="$doc->visibility === 'public' ? 'success' : 'neutral'">
                                    {{ $doc->visibility === 'public' ? 'Publik' : 'Privat' }}
                                </x-ui.badge>
                                <p class="mt-1 text-ink-muted tabular-nums">{{ number_format($doc->download_count) }} unduhan</p>
                            </td>
                            <td class="px-5 py-4">
                                <x-ui.badge :tone="$doc->status->badgeTone()" :icon="$doc->status->icon()">
                                    {{ $doc->status->label() }}
                                </x-ui.badge>
                            </td>
                            <td class="px-5 py-4 text-right space-x-1.5 whitespace-nowrap">
                                <x-ui.button :href="route('admin.dokumen.unduh', $doc)" variant="neutral" size="sm">Unduh Internal</x-ui.button>
                                @if(auth('admin')->user()->hasAnyPermission(['documents.upload', 'documents.publish']))
                                    <x-ui.button :href="route('admin.dokumen.edit', $doc)" variant="neutral" size="sm">Edit</x-ui.button>
                                @endif
                                @can('documents.publish')
                                    @if($doc->status !== \App\Enums\ContentStatus::Published)
                                        <form action="{{ route('admin.dokumen.review', $doc) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="decision" value="approve">
                                            <x-ui.button type="submit" variant="primary" size="sm">Lolos &amp; Terbitkan</x-ui.button>
                                        </form>
                                    @else
                                        <form action="{{ route('admin.dokumen.review', $doc) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="decision" value="archive">
                                            <x-ui.button type="submit" variant="danger" size="sm">Tarik ke Arsip</x-ui.button>
                                        </form>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 pb-5"><x-ui.pagination :paginator="$documents" /></div>
    @else
        <div class="p-6"><x-ui.empty-state icon="download" title="Belum Ada Dokumen" description="Unggah dokumen resmi yang telah diverifikasi bebas dari data pribadi warga." /></div>
    @endif
</div>
@endsection
