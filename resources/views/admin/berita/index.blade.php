@extends('layouts.admin')

@section('page_title', 'Kelola Berita Desa')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.berita.index') }}" class="rounded border px-3 py-1.5 text-sm {{ $status === '' ? 'border-brand-green bg-brand-mist font-semibold text-brand-forest' : 'border-line bg-white text-ink' }}">
            Semua ({{ array_sum($statusCounts) }})
        </a>
        @foreach(\App\Enums\ContentStatus::cases() as $case)
            <a href="{{ route('admin.berita.index', ['status' => $case->value]) }}" class="rounded border px-3 py-1.5 text-sm {{ $status === $case->value ? 'border-brand-green bg-brand-mist font-semibold text-brand-forest' : 'border-line bg-white text-ink' }}">
                {{ $case->label() }} ({{ $statusCounts[$case->value] ?? 0 }})
            </a>
        @endforeach
    </div>

    @can('news.create')
        <x-ui.button :href="route('admin.berita.create')" variant="primary">
            <x-ui.icon name="plus" class="w-4 h-4" />
            <span>Tulis Berita Baru</span>
        </x-ui.button>
    @endcan
</div>

<form action="{{ route('admin.berita.index') }}" method="GET" class="flex gap-2">
    @if($status !== '')
        <input type="hidden" name="status" value="{{ $status }}">
    @endif
    <input type="search" name="q" value="{{ $search }}" placeholder="Cari judul berita..." class="min-h-[42px] flex-1 max-w-md rounded border border-line-strong bg-white px-3 text-sm">
    <x-ui.button type="submit" variant="neutral">Cari</x-ui.button>
</form>

<div class="overflow-hidden rounded-lg border border-line bg-white">
    @if($posts->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-5 py-3.5 border-b border-line">Judul Berita</th>
                        <th class="px-5 py-3.5 border-b border-line">Kategori &amp; Penulis</th>
                        <th class="px-5 py-3.5 border-b border-line">Status</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($posts as $post)
                        <tr x-data="{ rejectOpen: false }">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $post->title }}</p>
                                <p class="text-xs text-ink-muted tabular-nums">
                                    /{{ $post->slug }} &bull; Diperbarui {{ $post->updated_at->format('d/m/Y H:i') }}
                                </p>
                                @if($post->rejection_note)
                                    <p class="mt-1 text-xs text-semantic-danger-text">Catatan revisi: {{ $post->rejection_note }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-xs">
                                <p class="font-medium text-brand-forest">{{ $post->category?->name ?? 'Belum tersedia' }}</p>
                                <p class="text-ink-muted">{{ $post->author?->name ?? 'Belum tersedia' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <x-ui.badge :tone="$post->status->badgeTone()" :icon="$post->status->icon()">
                                    {{ $post->status->label() }}
                                </x-ui.badge>
                            </td>
                            <td class="px-5 py-4 text-right space-x-1.5 whitespace-nowrap">
                                <x-ui.button :href="route('admin.berita.preview', $post)" variant="neutral" size="sm" target="_blank">
                                    <x-ui.icon name="eye" class="w-3.5 h-3.5" />
                                    <span>Preview</span>
                                </x-ui.button>

                                @if(auth('admin')->user()->hasAnyPermission(['news.update', 'news.publish']))
                                    <x-ui.button :href="route('admin.berita.edit', $post)" variant="neutral" size="sm">Edit</x-ui.button>
                                @endif

                                @can('news.publish')
                                    @if($post->status !== \App\Enums\ContentStatus::Published)
                                        <form action="{{ route('admin.berita.review', $post) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="decision" value="approve">
                                            <x-ui.button type="submit" variant="primary" size="sm">Terbitkan</x-ui.button>
                                        </form>
                                    @endif
                                @endcan

                                @if(auth('admin')->user()->hasAnyPermission(['news.review', 'news.publish']) && $post->status === \App\Enums\ContentStatus::PendingReview)
                                    <x-ui.button type="button" @click="rejectOpen = !rejectOpen" variant="danger" size="sm">Tolak / Revisi</x-ui.button>
                                @endif

                                <div x-show="rejectOpen" x-cloak class="mt-3 rounded border border-semantic-danger-border bg-semantic-danger-bg p-3 text-left">
                                    <form action="{{ route('admin.berita.review', $post) }}" method="POST" class="space-y-2">
                                        @csrf
                                        <input type="hidden" name="decision" value="reject">
                                        <label class="block text-xs font-semibold text-semantic-danger-text">Alasan Penolakan / Catatan Revisi:</label>
                                        <textarea name="rejection_note" rows="2" required class="w-full rounded border border-semantic-danger-border bg-white p-2 text-xs text-ink"></textarea>
                                        <x-ui.button type="submit" variant="danger" size="sm">Kirim Catatan Revisi</x-ui.button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 pb-5"><x-ui.pagination :paginator="$posts" /></div>
    @else
        <div class="p-6"><x-ui.empty-state icon="newspaper" title="Belum Ada Berita" description="Belum ada berita sesuai filter yang dipilih." /></div>
    @endif
</div>
@endsection
