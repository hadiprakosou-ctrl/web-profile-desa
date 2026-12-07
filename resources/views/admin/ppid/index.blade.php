@extends('layouts.admin')

@section('page_title', 'Portal Informasi Publik (PPID Desa)')

@section('content')
@unless(\App\Models\SiteSetting::isEnabled('module_service_guide_enabled', false))
    <x-ui.alert tone="warning" title="Modul Layanan &amp; PPID Publik Dinonaktifkan">
        Halaman publik <code>/ppid</code> dan <code>/layanan-warga</code> sedang dinonaktifkan di Pengaturan Website. Daftar informasi tetap aman tersimpan di panel ini.
    </x-ui.alert>
@endunless

<div class="flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-ink-muted">Kelola Daftar Informasi Publik (DIP) sesuai klasifikasi Berkala, Serta-Merta, dan Tersedia Setiap Saat.</p>
    @if($adminUser?->hasAnyPermission(['services.manage', 'services.publish']))
        <a href="{{ route('admin.ppid.create') }}"
           class="inline-flex min-h-[42px] items-center gap-2 rounded bg-brand-forest px-4 text-sm font-semibold text-white hover:bg-brand-green">
            <x-ui.icon name="plus" class="h-4 w-4" />
            <span>Tambah Item Informasi PPID</span>
        </a>
    @endif
</div>

<div class="overflow-hidden rounded-lg border border-line bg-white">
    @if($items->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="border-b border-line px-5 py-3.5">Judul Informasi &amp; Unit</th>
                        <th class="border-b border-line px-5 py-3.5">Klasifikasi</th>
                        <th class="border-b border-line px-5 py-3.5">Tahun &amp; Lampiran</th>
                        <th class="border-b border-line px-5 py-3.5">Status</th>
                        <th class="border-b border-line px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($items as $item)
                        <tr class="hover:bg-surface-alt/40">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $item->title }}</p>
                                <p class="mt-1 text-xs text-ink-muted">Unit Penanggung Jawab: {{ $item->responsible_unit }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <x-ui.badge :tone="$item->classification->badgeTone()">{{ $item->classification->label() }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-4 text-xs">
                                <p class="font-medium text-ink tabular-nums">{{ $item->published_year }}</p>
                                @if($item->document)
                                    <p class="text-brand-forest">Dokumen: {{ $item->document->title }}</p>
                                @elseif($item->external_url)
                                    <p class="text-ink-muted">Tautan Eksternal</p>
                                @else
                                    <p class="text-ink-muted">Tanpa lampiran digital</p>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <x-ui.badge :tone="$item->status->badgeTone()">{{ $item->status->label() }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                @if($adminUser?->hasAnyPermission(['services.view', 'services.manage', 'services.publish']))
                                    <a href="{{ route('admin.ppid.edit', $item) }}"
                                       class="text-xs font-semibold text-brand-forest hover:underline">Kelola</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($items->hasPages())
            <div class="border-t border-line px-5 py-4">
                {{ $items->links() }}
            </div>
        @endif
    @else
        <div class="p-8 text-center">
            <p class="text-sm text-ink-muted">Belum ada item informasi publik PPID yang terdaftar.</p>
        </div>
    @endif
</div>
@endsection
