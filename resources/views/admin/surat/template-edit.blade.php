@extends('layouts.admin')

@section('page_title', 'Edit Template '.$letterType->name)
@section('back_url', route('admin.surat.templates.index'))
@section('back_label', 'Template Surat')
@section('back_short_label', 'Template')

@section('content')
<div class="max-w-4xl space-y-6">
    <form action="{{ route('admin.surat.templates.update', $letterType) }}" method="POST" class="rounded-lg border border-line bg-white p-6 space-y-5">
        @csrf
        @method('PUT')

        <div class="flex flex-wrap gap-6 border-b border-line pb-4">
            <label class="flex items-center gap-2 text-sm text-ink">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $letterType->is_active)) class="h-4 w-4 rounded border-line-strong text-brand-green">
                <span>Jenis surat aktif ditampilkan di portal warga</span>
            </label>
            <label class="flex items-center gap-2 text-sm text-ink">
                <input type="checkbox" name="supports_digital_signature" value="1" @checked(old('supports_digital_signature', $letterType->supports_digital_signature)) class="h-4 w-4 rounded border-line-strong text-brand-green">
                <span>Mendukung unduh dokumen digital / TTE</span>
            </label>
        </div>

        @php($tpl = $letterType->activeTemplate)
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="numbering_format" class="mb-1.5 block text-sm font-medium text-ink">Format Nomor Surat</label>
                <input id="numbering_format" type="text" name="numbering_format" value="{{ old('numbering_format', $tpl?->numbering_format ?? '470/{seq}/{roman_month}/{year}') }}" required
                       class="min-h-[42px] w-full rounded border border-line-strong px-3 font-mono text-sm text-ink">
            </div>
            <div>
                <label for="signatory_title" class="mb-1.5 block text-sm font-medium text-ink">Jabatan Penandatangan</label>
                <input id="signatory_title" type="text" name="signatory_title" value="{{ old('signatory_title', $tpl?->signatory_title ?? 'Kepala Desa Satriamekar') }}" required
                       class="min-h-[42px] w-full rounded border border-line-strong px-3 text-sm text-ink">
            </div>
            <div class="sm:col-span-2">
                <label for="subject_line" class="mb-1.5 block text-sm font-medium text-ink">Judul / Kop Isi Surat</label>
                <input id="subject_line" type="text" name="subject_line" value="{{ old('subject_line', $tpl?->subject_line ?? strtoupper($letterType->name)) }}" required
                       class="min-h-[42px] w-full rounded border border-line-strong px-3 text-sm text-ink">
            </div>
            <div class="sm:col-span-2">
                <label for="legal_notice" class="mb-1.5 block text-sm font-medium text-ink">Catatan Ketentuan / Peringatan di Formulir Warga</label>
                <input id="legal_notice" type="text" name="legal_notice" value="{{ old('legal_notice', $letterType->legal_notice) }}"
                       class="min-h-[42px] w-full rounded border border-line-strong px-3 text-sm text-ink">
            </div>
        </div>

        <div class="rounded-md border border-line bg-surface-alt p-3.5 text-xs text-ink-muted">
            <strong>Placeholder Tersedia:</strong>
            <code>@{{pemohon.nama}}</code>, <code>@{{pemohon.nik}}</code>, <code>@{{pemohon.no_kk}}</code>, <code>@{{pemohon.ttl}}</code>, <code>@{{pemohon.alamat}}</code>, <code>@{{surat.nomor}}</code>, <code>@{{surat.keperluan}}</code>,
            @foreach($letterType->fieldDefinitions() as $f)
                <code>@{{data.{{ $f['key'] }}}}</code>@if(! $loop->last), @endif
            @endforeach
        </div>

        <div>
            <label for="body_html" class="mb-1.5 block text-sm font-medium text-ink">Isi Template HTML Surat</label>
            <textarea id="body_html" name="body_html" rows="12" required class="w-full rounded border border-line-strong px-3 py-2 font-mono text-xs text-ink">{{ old('body_html', $tpl?->body_html) }}</textarea>
        </div>

        <div>
            <label for="closing_note" class="mb-1.5 block text-sm font-medium text-ink">Paragraf Penutup</label>
            <textarea id="closing_note" name="closing_note" rows="3" class="w-full rounded border border-line-strong px-3 py-2 text-sm text-ink">{{ old('closing_note', $tpl?->closing_note) }}</textarea>
        </div>

        <div class="flex justify-end border-t border-line pt-4">
            <x-ui.button type="submit" variant="primary">Simpan Template Surat</x-ui.button>
        </div>
    </form>
</div>
@endsection
