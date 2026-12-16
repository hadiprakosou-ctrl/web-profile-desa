@extends('layouts.admin')

@section('page_title', "Mapping Kolom Impor | Batch #{$batch->id}")
@section('back_url', route('admin.impor.index'))
@section('back_label', 'Riwayat Impor')
@section('back_short_label', 'Impor')

@section('content')
<div class="rounded-lg border border-line bg-white p-4">
    <ol class="grid grid-cols-2 gap-2 text-xs font-semibold sm:grid-cols-5">
        <li class="rounded bg-surface-alt px-3 py-2 text-ink-muted">1. Dataset</li>
        <li class="rounded bg-surface-alt px-3 py-2 text-ink-muted">2. Unggah</li>
        <li class="rounded bg-brand-mist px-3 py-2 text-brand-forest">3. Mapping Kolom</li>
        <li class="rounded bg-surface-alt px-3 py-2 text-ink-muted">4. Preview</li>
        <li class="rounded bg-surface-alt px-3 py-2 text-ink-muted">5. Commit</li>
    </ol>
</div>

<form action="{{ route('admin.impor.validate', $batch) }}" method="POST" class="rounded-lg border border-line bg-white p-6 space-y-6">
    @csrf

    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-4">
        <div>
            <h2 class="font-heading text-base font-bold text-ink">Petakan Kolom File ke Kolom Sistem</h2>
            <p class="text-xs text-ink-muted">Dataset: <strong>{{ $batch->dataset_key->label() }}</strong> &bull; Berkas: {{ $batch->source_filename }} ({{ $batch->total_rows }} baris)</p>
        </div>
    </div>

    <div class="rounded-md border border-line bg-surface-alt px-4 py-3 text-xs text-ink-muted">
        Jika nama atau urutan kolom pada file Excel/CSV berbeda dari template resmi, cukup pasangkan setiap kolom target di kiri dengan kolom yang sesuai dari file Anda di sebelah kanan (sistem sudah mencocokkan nama kolom umum secara otomatis).
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                <tr>
                    <th class="px-4 py-3 border-b border-line">Kolom Sistem Target</th>
                    <th class="px-4 py-3 border-b border-line">Keterangan</th>
                    <th class="px-4 py-3 border-b border-line">Kolom dari File Excel/CSV</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach($targetFields as $fieldKey => $meta)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs font-semibold text-ink">
                            {{ $fieldKey }}
                            @if(!empty($meta['required']))
                                <span class="text-semantic-danger-text">*</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-ink-muted">{{ $meta['label'] ?? $fieldKey }}</td>
                        <td class="px-4 py-3">
                            <select name="mapping[{{ $fieldKey }}]" class="min-h-[40px] w-full rounded border border-line-strong bg-white px-3 text-sm">
                                <option value="">Pilih Kolom (Abaikan)</option>
                                @foreach($sourceHeaders as $header)
                                    @php
                                        $sample = $sampleRowData[$header] ?? null;
                                        $samplePreview = ($sample !== null && $sample !== '')
                                            ? ' (contoh: '.\Illuminate\Support\Str::limit((string) $sample, 28).')'
                                            : '';
                                    @endphp
                                    <option value="{{ $header }}" @selected(($autoMapping[$fieldKey] ?? '') === $header)>{{ $header }}{{ $samplePreview }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="max-w-md">
        <x-forms.select name="duplicate_policy" label="Kebijakan Penanganan Baris Duplikat" required>
            <option value="skip" @selected($batch->duplicate_policy === 'skip')>Lewati (Skip) baris duplikat</option>
            @if($batch->dataset_key->allowsUpdateDuplicate())
                <option value="update" @selected($batch->duplicate_policy === 'update')>Perbarui (Update) baris eksisting</option>
            @endif
        </x-forms.select>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
        <a href="{{ route('admin.impor.index') }}" class="text-sm font-medium text-ink-muted hover:text-ink">&larr; Kembali</a>
        <x-ui.button type="submit" variant="primary" size="lg">Validasi &amp; Lihat Preview &rarr;</x-ui.button>
    </div>
</form>
@endsection
