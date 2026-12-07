@extends('layouts.admin')

@section('page_title', 'Visi & Misi Pemerintah Desa')

@section('content')
<div class="space-y-8">
    <form action="{{ route('admin.visi-misi.store') }}" method="POST" class="rounded-lg border border-line bg-white p-6 space-y-5" x-data="{ missions: [''] }">
        @csrf
        <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-3">Tambah Periode Visi &amp; Misi Baru</h2>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-4">
            <x-forms.input name="period_start" label="Tahun Mulai" type="number" :value="date('Y')" required />
            <x-forms.input name="period_end" label="Tahun Berakhir" type="number" :value="date('Y') + 6" required />
            <x-forms.select name="status" label="Status" required>
                <option value="published">Terbit</option>
                <option value="draft">Draft</option>
                <option value="archived">Arsip</option>
            </x-forms.select>
            <div class="flex items-end pb-2">
                <label class="flex items-center gap-2 text-sm font-medium text-ink cursor-pointer">
                    <input type="checkbox" name="is_current" value="1" checked class="h-4 w-4 rounded border-line-strong text-brand-green">
                    <span>Periode Aktif Saat Ini</span>
                </label>
            </div>
        </div>

        <x-forms.textarea name="vision_text" label="Teks Visi Desa" rows="3" required />
        <x-forms.input name="source_note" label="Sumber Dokumen (Misal: RPJMDes 2026 s.d. 2034)" />

        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <label class="text-sm font-medium text-ink">Daftar Misi Desa</label>
                <button type="button" @click="missions.push('')" class="text-sm font-semibold text-brand-green hover:underline">+ Tambah Poin Misi</button>
            </div>
            <template x-for="(item, idx) in missions" :key="idx">
                <div class="flex gap-2">
                    <input type="text" name="missions[]" x-model="missions[idx]" placeholder="Tuliskan poin misi..." class="min-h-[44px] flex-1 rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                    <button type="button" x-show="missions.length > 1" @click="missions.splice(idx, 1)" class="rounded border border-line px-3 text-xs text-semantic-danger-text hover:bg-semantic-danger-bg">Hapus</button>
                </div>
            </template>
        </div>

        <div class="flex justify-end">
            <x-ui.button type="submit" variant="primary">Simpan Visi &amp; Misi</x-ui.button>
        </div>
    </form>

    <section class="space-y-4">
        <h2 class="font-heading text-base font-bold text-ink">Daftar Visi &amp; Misi Tersimpan</h2>
        @forelse($visions as $vision)
            <div class="rounded-lg border border-line bg-white p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="font-heading text-base font-bold text-ink tabular-nums">Periode {{ $vision->period_start }} s.d. {{ $vision->period_end }}</span>
                        @if($vision->is_current)
                            <x-ui.badge tone="success" icon="check-circle">Aktif Berlaku</x-ui.badge>
                        @endif
                        <x-ui.badge :tone="$vision->status->badgeTone()">{{ $vision->status->label() }}</x-ui.badge>
                    </div>
                </div>
                <p class="font-medium text-ink">“{{ $vision->vision_text }}”</p>
                @if($vision->missions->isNotEmpty())
                    <ol class="list-decimal pl-5 space-y-1 text-sm text-ink-muted">
                        @foreach($vision->missions as $mission)
                            <li>{{ $mission->mission_text }}</li>
                        @endforeach
                    </ol>
                @endif
            </div>
        @empty
            <x-ui.empty-state icon="target" title="Belum Ada Visi & Misi" description="Gunakan formulir di atas untuk menambahkan dokumen Visi dan Misi desa." />
        @endforelse
    </section>
</div>
@endsection
