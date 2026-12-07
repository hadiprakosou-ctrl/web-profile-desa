@extends('layouts.admin')

@section('page_title', 'Direktori UMKM & Produk Lokal')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <p class="text-sm text-ink-muted">Kelola profil UMKM warga dan produk lokal. Kontak publik hanya tayang jika izin tertulis dicatat.</p>
    @can('umkm.manage')
        <x-ui.button :href="route('admin.umkm.create')" variant="primary">
            <x-ui.icon name="plus" class="w-4 h-4" />
            <span>Tambah Profil UMKM</span>
        </x-ui.button>
    @endcan
</div>

<div class="overflow-hidden rounded-lg border border-line bg-white">
    @if($businesses->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-5 py-3.5 border-b border-line">Nama Usaha &amp; Pemilik</th>
                        <th class="px-5 py-3.5 border-b border-line">Wilayah &amp; Izin Kontak</th>
                        <th class="px-5 py-3.5 border-b border-line">Produk</th>
                        <th class="px-5 py-3.5 border-b border-line">Status</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($businesses as $business)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $business->business_name }}</p>
                                <p class="text-xs text-ink-muted">{{ $business->category?->name }} &bull; {{ $business->owner_display_name }}</p>
                            </td>
                            <td class="px-5 py-4 text-xs">
                                <p class="font-medium text-ink">{{ $business->administrativeUnit?->unit_name }}</p>
                                @if($business->public_contact_consent)
                                    <span class="text-semantic-success-text font-medium">Izin Kontak Publik: Ya</span>
                                @else
                                    <span class="text-ink-muted">Kontak Disembunyikan</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 tabular-nums text-ink">{{ $business->products_count }} produk</td>
                            <td class="px-5 py-4">
                                <x-ui.badge :tone="$business->status->badgeTone()">{{ $business->status->label() }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-4 text-right space-x-1.5 whitespace-nowrap">
                                <x-ui.button :href="route('admin.umkm.edit', $business)" variant="neutral" size="sm">Kelola</x-ui.button>
                                @can('umkm.publish')
                                    @if($business->status !== \App\Enums\ContentStatus::Published)
                                        <form action="{{ route('admin.umkm.review', $business) }}" method="POST" class="inline">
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
        <div class="px-5 pb-5"><x-ui.pagination :paginator="$businesses" /></div>
    @else
        <div class="p-6"><x-ui.empty-state icon="store" title="Belum Ada Data UMKM" description="Tambahkan profil UMKM manual atau impor dari spreadsheet." /></div>
    @endif
</div>
@endsection
