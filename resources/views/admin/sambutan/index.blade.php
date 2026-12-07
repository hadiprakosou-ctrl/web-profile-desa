@extends('layouts.admin')

@section('page_title', 'Sambutan Kepala Desa')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <p class="text-sm text-ink-muted">Kelola sambutan Kepala Desa beserta alur persetujuan publikasi.</p>
    @can('greetings.manage')
        <x-ui.button :href="route('admin.sambutan.create')" variant="primary">
            <x-ui.icon name="plus" class="w-4 h-4" />
            <span>Buat Sambutan</span>
        </x-ui.button>
    @endcan
</div>

<div class="overflow-hidden rounded-lg border border-line bg-white">
    @if($greetings->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-5 py-3.5 border-b border-line">Judul &amp; Penyampai</th>
                        <th class="px-5 py-3.5 border-b border-line">Status</th>
                        <th class="px-5 py-3.5 border-b border-line">Terakhir Diubah</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($greetings as $greeting)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $greeting->headline }}</p>
                                <p class="text-xs text-ink-muted">{{ $greeting->speaker_name }} &mdash; {{ $greeting->speaker_title }}</p>
                                @if($greeting->rejection_note)
                                    <p class="mt-1 text-xs text-semantic-danger-text">Catatan revisi: {{ $greeting->rejection_note }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <x-ui.badge :tone="$greeting->status->badgeTone()" :icon="$greeting->status->icon()">
                                    {{ $greeting->status->label() }}
                                </x-ui.badge>
                            </td>
                            <td class="px-5 py-4 text-xs text-ink-muted tabular-nums">{{ $greeting->updated_at->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-4 text-right space-x-2 whitespace-nowrap">
                                @can('greetings.manage')
                                    <x-ui.button :href="route('admin.sambutan.edit', $greeting)" variant="neutral" size="sm">Edit</x-ui.button>
                                @endcan
                                @can('greetings.publish')
                                    @if($greeting->status !== \App\Enums\ContentStatus::Published)
                                        <form action="{{ route('admin.sambutan.review', $greeting) }}" method="POST" class="inline">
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
        <div class="px-5 pb-5">
            <x-ui.pagination :paginator="$greetings" />
        </div>
    @else
        <div class="p-6">
            <x-ui.empty-state icon="file-edit" title="Belum Ada Sambutan Kepala Desa" description="Klik tombol Buat Sambutan untuk menyusun kata sambutan resmi." />
        </div>
    @endif
</div>
@endsection
