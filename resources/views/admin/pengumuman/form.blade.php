@extends('layouts.admin')

@section('page_title', $announcement->exists ? 'Edit Pengumuman' : 'Buat Pengumuman Baru')
@section('back_url', route('admin.pengumuman.index'))
@section('back_label', 'Daftar Pengumuman')
@section('back_short_label', 'Pengumuman')

@section('content')
<form action="{{ $announcement->exists ? route('admin.pengumuman.update', $announcement) : route('admin.pengumuman.store') }}" method="POST" enctype="multipart/form-data" class="rounded-lg border border-line bg-white p-6 space-y-5">
    @csrf
    @if($announcement->exists) @method('PUT') @endif

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-forms.input name="title" label="Judul Pengumuman" :value="$announcement->title" required />
        <x-forms.select name="priority" label="Prioritas" required>
            @foreach(\App\Enums\AnnouncementPriority::cases() as $priority)
                <option value="{{ $priority->value }}" @selected(old('priority', $announcement->priority?->value ?? 'info') === $priority->value)>
                    {{ $priority->label() }}
                </option>
            @endforeach
        </x-forms.select>
        <x-forms.input name="starts_at" label="Mulai Tayang (Opsional)" type="datetime-local" :value="$announcement->starts_at?->format('Y-m-d\TH:i')" />
        <x-forms.input name="ends_at" label="Berakhir Tayang (Opsional)" type="datetime-local" :value="$announcement->ends_at?->format('Y-m-d\TH:i')" helper="Otomatis tersembunyi di publik setelah tanggal ini" />
    </div>

    <x-forms.input name="slug" label="Slug URL (Opsional)" :value="$announcement->slug" />
    <x-forms.textarea name="content" label="Isi Pengumuman (HTML aman disanitasi saat simpan)" :value="$announcement->content" rows="8" required />

    <div>
        <label for="field_attachment" class="mb-1.5 block text-sm font-medium text-ink">Lampiran Dokumen/Surat (PDF/JPG/PNG/WebP, maks 5 MB)</label>
        <input id="field_attachment" type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp" class="block w-full text-sm text-ink file:mr-3 file:rounded file:border file:border-line-strong file:bg-surface-alt file:px-3 file:py-2">
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
        <a href="{{ route('admin.pengumuman.index') }}" class="text-sm font-medium text-ink-muted hover:text-ink">&larr; Kembali</a>
        <div class="flex flex-wrap gap-2">
            <x-ui.button type="submit" name="workflow_action" value="draft" variant="neutral">Simpan Draft</x-ui.button>
            <x-ui.button type="submit" name="workflow_action" value="pending_review" variant="secondary">Ajukan Review</x-ui.button>
            @can('announcements.publish')
                <x-ui.button type="submit" name="workflow_action" value="publish" variant="primary">Terbitkan Langsung</x-ui.button>
            @endcan
        </div>
    </div>
</form>
@endsection
