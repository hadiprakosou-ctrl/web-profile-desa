@extends('layouts.admin')

@section('page_title', 'Panduan Layanan Administrasi Warga')

@section('content')
@unless(\App\Models\SiteSetting::isEnabled('module_service_guide_enabled', false))
    <x-ui.alert tone="warning" title="Modul Layanan &amp; PPID Publik Dinonaktifkan">
        Halaman publik <code>/layanan-warga</code> dan <code>/ppid</code> sedang dinonaktifkan di Pengaturan Website. Data panduan tetap tersimpan aman.
    </x-ui.alert>
@endunless

<div class="flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-ink-muted">Kelola informasi persyaratan berkas, alur loket, dan estimasi waktu layanan surat tanpa mengumpulkan NIK warga.</p>
    @if($adminUser?->hasAnyPermission(['services.manage', 'services.publish']))
        <a href="{{ route('admin.layanan.create') }}"
           class="inline-flex min-h-[42px] items-center gap-2 rounded bg-brand-forest px-4 text-sm font-semibold text-white hover:bg-brand-green">
            <x-ui.icon name="plus" class="h-4 w-4" />
            <span>Tambah Panduan Layanan</span>
        </a>
    @endif
</div>

<div class="overflow-hidden rounded-lg border border-line bg-white">
    @if($guides->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="border-b border-line px-5 py-3.5">Urutan &amp; Nama Layanan</th>
                        <th class="border-b border-line px-5 py-3.5">Kategori</th>
                        <th class="border-b border-line px-5 py-3.5">Estimasi &amp; Biaya</th>
                        <th class="border-b border-line px-5 py-3.5">Status</th>
                        <th class="border-b border-line px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($guides as $guide)
                        <tr class="hover:bg-surface-alt/40">
                            <td class="px-5 py-4">
                                <span class="mr-2 inline-block rounded bg-surface-alt px-2 py-0.5 font-mono text-xs text-ink-muted">#{{ $guide->sort_order }}</span>
                                <span class="font-semibold text-ink">{{ $guide->title }}</span>
                                <p class="mt-1 text-xs text-ink-muted">
                                    {{ count($guide->requirements_json ?? []) }} syarat &bull; {{ count($guide->steps_json ?? []) }} langkah
                                    @if($guide->formDocument)
                                        &bull; Blangko: {{ $guide->formDocument->title }}
                                    @endif
                                </p>
                            </td>
                            <td class="px-5 py-4 text-xs text-ink-muted">
                                {{ $guide->category->label() }}
                            </td>
                            <td class="px-5 py-4 text-xs">
                                <p class="font-medium text-ink">{{ $guide->estimated_duration }}</p>
                                <p class="text-semantic-success-text">{{ $guide->fee_note }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <x-ui.badge :tone="$guide->status->badgeTone()">{{ $guide->status->label() }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                @if($guide->status === \App\Enums\ContentStatus::Published)
                                    <a href="{{ route('layanan.show', $guide->slug) }}" target="_blank" rel="noopener noreferrer"
                                       class="mr-3 text-xs font-semibold text-ink-muted hover:text-brand-forest">Pratinjau</a>
                                @endif
                                @if($adminUser?->hasAnyPermission(['services.view', 'services.manage', 'services.publish']))
                                    <a href="{{ route('admin.layanan.edit', $guide) }}"
                                       class="text-xs font-semibold text-brand-forest hover:underline">Kelola</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($guides->hasPages())
            <div class="border-t border-line px-5 py-4">
                {{ $guides->links() }}
            </div>
        @endif
    @else
        <div class="p-8 text-center">
            <p class="text-sm text-ink-muted">Belum ada panduan layanan yang ditambahkan.</p>
        </div>
    @endif
</div>
@endsection
