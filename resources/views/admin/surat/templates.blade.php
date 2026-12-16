@extends('layouts.admin')

@section('page_title', 'Master & Template 12 Jenis Surat')

@section('content')
<div class="rounded-lg border border-line bg-white overflow-hidden">
    <div class="border-b border-line px-5 py-4 flex items-center justify-between">
        <div>
            <h2 class="font-heading text-base font-bold text-ink">Daftar Jenis Surat &amp; Format Template Resmi</h2>
            <p class="text-xs text-ink-muted">Kelola format penomoran, teks isi otomatis, serta status aktif masing-masing dari 12 surat.</p>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-line text-sm">
            <thead class="bg-surface-alt text-left text-xs font-semibold uppercase tracking-wider text-ink-muted">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Jenis Surat</th>
                    <th class="px-4 py-3">Format Nomor</th>
                    <th class="px-4 py-3">Syarat / Pengajuan</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach($letterTypes as $type)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs font-semibold text-ink">{{ $type->code }}</td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-ink">{{ $type->name }}</p>
                            <p class="text-xs text-ink-muted">{{ $type->category }}</p>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-ink-muted">{{ $type->activeTemplate?->numbering_format ?? '-' }}</td>
                        <td class="px-4 py-3 text-xs text-ink-muted">{{ $type->requirements->count() }} syarat &bull; {{ $type->applications_count }} pengajuan</td>
                        <td class="px-4 py-3">
                            <x-ui.badge :tone="$type->is_active ? 'success' : 'neutral'">
                                {{ $type->is_active ? 'Aktif' : 'Nonaktif' }}
                            </x-ui.badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <x-ui.button :href="route('admin.surat.templates.edit', $type)" variant="secondary" size="sm">Edit Template</x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
