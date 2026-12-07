@extends('layouts.admin')

@section('page_title', 'Impor Data Excel / CSV (Wizard)')

@section('content')
{{-- Stepper 5 Langkah --}}
<div class="rounded-lg border border-line bg-white p-4">
    <ol class="grid grid-cols-2 gap-2 text-xs font-semibold sm:grid-cols-5">
        <li class="rounded bg-brand-mist px-3 py-2 text-brand-forest">1. Pilih Dataset &amp; Template</li>
        <li class="rounded bg-brand-mist px-3 py-2 text-brand-forest">2. Unggah File</li>
        <li class="rounded bg-surface-alt px-3 py-2 text-ink-muted">3. Mapping Kolom</li>
        <li class="rounded bg-surface-alt px-3 py-2 text-ink-muted">4. Preview &amp; Validasi</li>
        <li class="rounded bg-surface-alt px-3 py-2 text-ink-muted">5. Commit &amp; Riwayat</li>
    </ol>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
    {{-- Template Resmi --}}
    <section class="lg:col-span-5 rounded-lg border border-line bg-white p-5 space-y-4">
        <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-2.5">1. Unduh Template Resmi Phase 1</h2>
        <p class="text-xs leading-relaxed text-ink-muted">Gunakan template resmi agar struktur kolom sesuai. Berkas yang memuat kolom terlarang (<code>nik</code>, <code>no_kk</code>, <code>tanggal_lahir</code>, dsb.) otomatis ditolak.</p>

        <ul class="divide-y divide-line text-sm">
            @foreach($datasets as $dataset)
                <li class="py-3 flex items-center justify-between gap-2">
                    <span class="font-medium text-ink">{{ $dataset->label() }}</span>
                    <div class="flex gap-1.5 shrink-0">
                        <a href="{{ route('admin.impor.template', [$dataset->value, 'format' => 'xlsx']) }}" class="rounded border border-line-strong px-2.5 py-1 text-xs font-semibold text-brand-forest hover:bg-brand-mist">.xlsx</a>
                        <a href="{{ route('admin.impor.template', [$dataset->value, 'format' => 'csv']) }}" class="rounded border border-line-strong px-2.5 py-1 text-xs font-semibold text-ink hover:bg-surface-alt">.csv</a>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Form Unggah File --}}
    <section class="lg:col-span-7 rounded-lg border border-line bg-white p-5 space-y-4">
        <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-2.5">2. Unggah Berkas Spreadsheet (.xlsx / .csv)</h2>

        @can('imports.create')
            <form action="{{ route('admin.impor.upload') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <x-forms.select name="dataset_key" label="Jenis Dataset Target" required>
                    <option value="">-- Pilih Dataset --</option>
                    @foreach($datasets as $dataset)
                        <option value="{{ $dataset->value }}">{{ $dataset->label() }}</option>
                    @endforeach
                </x-forms.select>

                <x-forms.select name="duplicate_policy" label="Kebijakan Jika Data Sudah Ada (Duplikat)" required>
                    <option value="skip">Lewati (Skip) | Jangan timpa data yang sudah ada</option>
                    <option value="update">Perbarui (Update) | Kecuali snapshot statistik</option>
                </x-forms.select>

                <div>
                    <label for="import_file" class="mb-1.5 block text-sm font-medium text-ink">
                        Pilih Berkas (.xlsx atau .csv UTF-8, maks {{ config('desa.import.max_file_kb') }} KB, maks {{ config('desa.import.max_rows') }} baris)
                        <span class="text-semantic-danger-text">*</span>
                    </label>
                    <input id="import_file" type="file" name="file" accept=".xlsx,.csv" required class="block w-full text-sm text-ink file:mr-3 file:rounded file:border file:border-line-strong file:bg-surface-alt file:px-3 file:py-2">
                </div>

                <x-ui.button type="submit" variant="primary" size="lg">Unggah &amp; Lanjut ke Mapping Kolom &rarr;</x-ui.button>
            </form>
        @else
            <x-ui.alert tone="info">Akun Anda hanya memiliki akses melihat riwayat batch impor.</x-ui.alert>
        @endcan
    </section>
</div>

{{-- Riwayat Batch Impor --}}
<section class="rounded-lg border border-line bg-white overflow-hidden">
    <div class="border-b border-line px-5 py-4">
        <h2 class="font-heading text-base font-bold text-ink">Riwayat Batch Impor</h2>
    </div>
    @if($batches->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-5 py-3 border-b border-line">Batch &amp; Dataset</th>
                        <th class="px-5 py-3 border-b border-line">Ringkasan Baris</th>
                        <th class="px-5 py-3 border-b border-line">Status</th>
                        <th class="px-5 py-3 border-b border-line text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($batches as $batch)
                        <tr>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-ink">#{{ $batch->id }} &mdash; {{ $batch->dataset_key->label() }}</p>
                                <p class="text-xs text-ink-muted">{{ $batch->source_filename }} &bull; {{ $batch->uploader?->name }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs tabular-nums text-ink">
                                Total: {{ $batch->total_rows }} &bull; Valid: {{ $batch->valid_rows }} &bull; Invalid: {{ $batch->invalid_rows }}
                            </td>
                            <td class="px-5 py-3.5">
                                <x-ui.badge :tone="$batch->status->badgeTone()" :icon="$batch->status->icon()">
                                    {{ $batch->status->label() }}
                                </x-ui.badge>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-1.5">
                                @if($batch->status === \App\Enums\ImportBatchStatus::Uploaded)
                                    <x-ui.button :href="route('admin.impor.mapping', $batch)" variant="primary" size="sm">Mapping</x-ui.button>
                                @else
                                    <x-ui.button :href="route('admin.impor.preview', $batch)" variant="neutral" size="sm">Lihat Preview</x-ui.button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 pb-5"><x-ui.pagination :paginator="$batches" /></div>
    @else
        <div class="p-6"><x-ui.empty-state icon="file-text" title="Belum Ada Riwayat Batch Impor" description="Unggah file spreadsheet melalui formulir di atas untuk memulai." /></div>
    @endif
</section>
@endsection
