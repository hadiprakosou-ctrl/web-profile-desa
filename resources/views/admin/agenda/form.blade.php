@extends('layouts.admin')

@section('page_title', $event->exists ? 'Edit Agenda Kegiatan' : 'Tambah Agenda Kegiatan')
@section('back_url', route('admin.agenda.index'))
@section('back_label', 'Daftar Agenda')
@section('back_short_label', 'Agenda')

@section('content')
<form action="{{ $event->exists ? route('admin.agenda.update', $event) : route('admin.agenda.store') }}" method="POST" enctype="multipart/form-data" class="rounded-lg border border-line bg-white p-6 space-y-5">
    @csrf
    @if($event->exists) @method('PUT') @endif

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-forms.input name="title" label="Nama Kegiatan / Agenda" :value="$event->title" required />
        <x-forms.input name="slug" label="Slug URL (Opsional)" :value="$event->slug" />
        <x-forms.input name="starts_at" label="Waktu Mulai" type="datetime-local" :value="$event->starts_at?->format('Y-m-d\TH:i')" required />
        <x-forms.input name="ends_at" label="Waktu Selesai (Opsional)" type="datetime-local" :value="$event->ends_at?->format('Y-m-d\TH:i')" />
        <x-forms.input name="location" label="Lokasi Pelaksanaan" :value="$event->location" />
        <x-forms.input name="organizer_name" label="Penyelenggara / Unit" :value="$event->organizer_name" />
        <x-forms.select name="event_status" label="Status Kegiatan" required>
            @foreach(\App\Enums\EventStatus::cases() as $es)
                <option value="{{ $es->value }}" @selected(old('event_status', $event->event_status?->value ?? 'upcoming') === $es->value)>
                    {{ $es->label() }}
                </option>
            @endforeach
        </x-forms.select>
        <x-forms.select name="related_news_id" label="Berita Terkait (Opsional)">
            <option value="">-- Tidak Ada --</option>
            @foreach($newsOptions as $news)
                <option value="{{ $news->id }}" @selected(old('related_news_id', $event->related_news_id) == $news->id)>
                    {{ $news->title }}
                </option>
            @endforeach
        </x-forms.select>
    </div>

    <x-forms.textarea name="description" label="Deskripsi &amp; Rincian Kegiatan" :value="$event->description" rows="6" required />

    <div>
        <label for="field_cover" class="mb-1.5 block text-sm font-medium text-ink">Gambar Sampul Agenda (Opsional)</label>
        <input id="field_cover" type="file" name="cover" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-ink file:mr-3 file:rounded file:border file:border-line-strong file:bg-surface-alt file:px-3 file:py-2">
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
        <a href="{{ route('admin.agenda.index') }}" class="text-sm font-medium text-ink-muted hover:text-ink">&larr; Kembali</a>
        <div class="flex flex-wrap gap-2">
            <x-ui.button type="submit" name="workflow_action" value="draft" variant="neutral">Simpan Draft</x-ui.button>
            <x-ui.button type="submit" name="workflow_action" value="publish" variant="primary">Terbitkan Agenda</x-ui.button>
        </div>
    </div>
</form>
@endsection
