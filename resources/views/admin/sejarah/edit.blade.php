@extends('layouts.admin')

@section('page_title', 'Sejarah Desa')

@section('content')
<div class="space-y-8">
    <form action="{{ route('admin.sejarah.update') }}" method="POST" enctype="multipart/form-data" class="rounded-lg border border-line bg-white p-6 space-y-5">
        @csrf
        @method('PUT')

        <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-3">Narasi Utama Sejarah Desa</h2>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-forms.input name="title" label="Judul Sejarah" :value="$history->title" required />
            <x-forms.select name="status" label="Status Publikasi" required>
                <option value="draft" @selected(old('status', $history->status?->value ?? 'draft') === 'draft')>Draft</option>
                <option value="published" @selected(old('status', $history->status?->value) === 'published')>Terbit</option>
            </x-forms.select>
        </div>

        <x-forms.textarea name="content" label="Isi Narasi Sejarah (Disanitasi HTMLPurifier saat simpan)" :value="$history->content" rows="8" required />

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-forms.input name="source_note" label="Sumber Referensi Sejarah" :value="$history->source_note" />
            <div>
                <label for="field_cover" class="mb-1.5 block text-sm font-medium text-ink">Foto Arsip / Dokumentasi Sejarah</label>
                <input id="field_cover" type="file" name="cover_image" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-ink file:mr-3 file:rounded file:border file:border-line-strong file:bg-surface-alt file:px-3 file:py-2">
            </div>
        </div>

        <div class="flex justify-end">
            <x-ui.button type="submit" variant="primary">Simpan Narasi Sejarah</x-ui.button>
        </div>
    </form>

    <section class="rounded-lg border border-line bg-white p-6 space-y-5">
        <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-3">Tonggak Sejarah (Timeline)</h2>

        @if($history->exists)
            <form action="{{ route('admin.sejarah.milestones.store') }}" method="POST" class="grid grid-cols-1 gap-4 rounded-md border border-line bg-surface-alt p-4 sm:grid-cols-12">
                @csrf
                <div class="sm:col-span-2">
                    <x-forms.input name="year_label" label="Tahun" required helper="Misal: 1984" />
                </div>
                <div class="sm:col-span-4">
                    <x-forms.input name="event_title" label="Judul Peristiwa" required />
                </div>
                <div class="sm:col-span-2">
                    <x-forms.input name="sort_order" label="Urutan" type="number" value="0" required />
                </div>
                <div class="sm:col-span-2">
                    <x-forms.select name="status" label="Status" required>
                        <option value="published">Terbit</option>
                        <option value="draft">Draft</option>
                    </x-forms.select>
                </div>
                <div class="sm:col-span-2 flex items-end">
                    <x-ui.button type="submit" variant="secondary" class="w-full">Tambah</x-ui.button>
                </div>
                <div class="sm:col-span-12">
                    <x-forms.textarea name="description" label="Keterangan Singkat" rows="2" />
                </div>
            </form>

            @if($history->milestones->isNotEmpty())
                <div class="divide-y divide-line">
                    @foreach($history->milestones as $milestone)
                        <div class="flex items-start justify-between gap-4 py-3">
                            <div>
                                <p class="font-semibold text-ink">
                                    <span class="text-brand-forest tabular-nums">{{ $milestone->year_label }}</span> &mdash; {{ $milestone->event_title }}
                                </p>
                                @if($milestone->description)
                                    <p class="mt-0.5 text-sm text-ink-muted">{{ $milestone->description }}</p>
                                @endif
                            </div>
                            <form action="{{ route('admin.sejarah.milestones.destroy', $milestone) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <x-ui.button type="submit" variant="danger" size="sm">Hapus</x-ui.button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        @else
            <p class="text-sm text-ink-muted">Simpan narasi utama sejarah desa terlebih dahulu untuk menambahkan tonggak timeline.</p>
        @endif
    </section>
</div>
@endsection
