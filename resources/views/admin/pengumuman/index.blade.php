@extends('layouts.admin')

@section('page_title', 'Pengumuman Resmi Desa')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.pengumuman.index') }}" class="rounded border px-3 py-1.5 text-sm {{ $status === '' ? 'border-brand-green bg-brand-mist font-semibold text-brand-forest' : 'border-line bg-white text-ink' }}">Semua</a>
        @foreach(\App\Enums\ContentStatus::cases() as $case)
            <a href="{{ route('admin.pengumuman.index', ['status' => $case->value]) }}" class="rounded border px-3 py-1.5 text-sm {{ $status === $case->value ? 'border-brand-green bg-brand-mist font-semibold text-brand-forest' : 'border-line bg-white text-ink' }}">
                {{ $case->label() }}
            </a>
        @endforeach
    </div>

    @can('announcements.manage')
        <x-ui.button :href="route('admin.pengumuman.create')" variant="primary">
            <x-ui.icon name="plus" class="w-4 h-4" />
            <span>Buat Pengumuman</span>
        </x-ui.button>
    @endcan
</div>

<div class="overflow-hidden rounded-lg border border-line bg-white">
    @if($announcements->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-5 py-3.5 border-b border-line">Judul &amp; Masa Tayang</th>
                        <th class="px-5 py-3.5 border-b border-line">Prioritas</th>
                        <th class="px-5 py-3.5 border-b border-line">Status</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($announcements as $item)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $item->title }}</p>
                                <p class="text-xs text-ink-muted tabular-nums">
                                    {{ $item->starts_at?->format('d/m/Y H:i') ?? 'Langsung' }} &ndash; {{ $item->ends_at?->format('d/m/Y H:i') ?? 'Tanpa batas' }}
                                </p>
                                @if($item->rejection_note)
                                    <p class="mt-1 text-xs text-semantic-danger-text">Catatan revisi: {{ $item->rejection_note }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <x-ui.badge :tone="$item->priority->badgeTone()" :icon="$item->priority->icon()">
                                    {{ $item->priority->label() }}
                                </x-ui.badge>
                            </td>
                            <td class="px-5 py-4">
                                <x-ui.badge :tone="$item->status->badgeTone()" :icon="$item->status->icon()">
                                    {{ $item->status->label() }}
                                </x-ui.badge>
                            </td>
                            <td class="px-5 py-4 text-right space-x-1.5 whitespace-nowrap">
                                <x-ui.button :href="route('admin.pengumuman.edit', $item)" variant="neutral" size="sm">Edit</x-ui.button>
                                @can('announcements.publish')
                                    @if($item->status !== \App\Enums\ContentStatus::Published)
                                        <form action="{{ route('admin.pengumuman.review', $item) }}" method="POST" class="inline">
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
        <div class="px-5 pb-5"><x-ui.pagination :paginator="$announcements" /></div>
    @else
        <div class="p-6"><x-ui.empty-state icon="megaphone" title="Belum Ada Pengumuman" description="Tambahkan pengumuman resmi untuk warga Desa Satria Mekar." /></div>
    @endif
</div>
@endsection
