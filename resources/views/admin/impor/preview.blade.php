@extends('layouts.admin')

@section('page_title', "Preview & Commit Impor | Batch #{$batch->id}")
@section('back_url', route('admin.impor.index'))
@section('back_label', 'Riwayat Impor')
@section('back_short_label', 'Impor')

@section('content')
<div class="rounded-lg border border-line bg-white p-4">
    <ol class="grid grid-cols-2 gap-2 text-xs font-semibold sm:grid-cols-5">
        <li class="rounded bg-surface-alt px-3 py-2 text-ink-muted">1. Dataset</li>
        <li class="rounded bg-surface-alt px-3 py-2 text-ink-muted">2. Unggah</li>
        <li class="rounded bg-surface-alt px-3 py-2 text-ink-muted">3. Mapping</li>
        <li class="rounded bg-brand-mist px-3 py-2 text-brand-forest">4. Preview &amp; Validasi</li>
        <li class="rounded {{ $batch->status === \App\Enums\ImportBatchStatus::Committed ? 'bg-semantic-success-bg text-semantic-success-text' : 'bg-surface-alt text-ink-muted' }}">5. Commit</li>
    </ol>
</div>

{{-- Ringkasan Batch --}}
<div class="grid grid-cols-2 gap-4 sm:grid-cols-5">
    <div class="rounded-lg border border-line bg-white p-4">
        <p class="text-xs uppercase text-ink-muted font-semibold">Total Baris</p>
        <p class="mt-1 font-heading text-2xl font-bold text-ink tabular-nums">{{ $batch->total_rows }}</p>
    </div>
    <div class="rounded-lg border border-line bg-white p-4">
        <p class="text-xs uppercase text-semantic-success-text font-semibold">Tambah (Insert)</p>
        <p class="mt-1 font-heading text-2xl font-bold text-ink tabular-nums">{{ $actionCounts['insert'] }}</p>
    </div>
    <div class="rounded-lg border border-line bg-white p-4">
        <p class="text-xs uppercase text-semantic-info-text font-semibold">Perbarui (Update)</p>
        <p class="mt-1 font-heading text-2xl font-bold text-ink tabular-nums">{{ $actionCounts['update'] }}</p>
    </div>
    <div class="rounded-lg border border-line bg-white p-4">
        <p class="text-xs uppercase text-ink-muted font-semibold">Lewati (Skip)</p>
        <p class="mt-1 font-heading text-2xl font-bold text-ink tabular-nums">{{ $actionCounts['skip'] }}</p>
    </div>
    <div class="rounded-lg border border-line {{ $batch->invalid_rows > 0 ? 'bg-semantic-danger-bg border-semantic-danger-border' : 'bg-white' }} p-4">
        <p class="text-xs uppercase text-semantic-danger-text font-semibold">Baris Galat</p>
        <p class="mt-1 font-heading text-2xl font-bold text-semantic-danger-text tabular-nums">{{ $batch->invalid_rows }}</p>
    </div>
</div>

{{-- Aksi Commit / Rollback / Batal --}}
<div class="rounded-lg border border-line bg-white p-5 flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-3">
        <x-ui.badge :tone="$batch->status->badgeTone()" :icon="$batch->status->icon()">{{ $batch->status->label() }}</x-ui.badge>
        <span class="text-sm text-ink-muted">{{ $batch->dataset_key->label() }} &bull; {{ $batch->source_filename }}</span>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        @if($batch->invalid_rows > 0)
            <x-ui.button :href="route('admin.impor.errors', $batch)" variant="neutral" size="sm">
                <x-ui.icon name="download" class="w-4 h-4" />
                <span>Unduh Laporan Galat (CSV)</span>
            </x-ui.button>
        @endif

        @if($batch->status === \App\Enums\ImportBatchStatus::Preview)
            <x-ui.button :href="route('admin.impor.mapping', $batch)" variant="neutral" size="sm">Ubah Mapping</x-ui.button>

            <form action="{{ route('admin.impor.cancel', $batch) }}" method="POST" class="inline">
                @csrf
                <x-ui.button type="submit" variant="neutral" size="sm">Batalkan Batch</x-ui.button>
            </form>

            @can('imports.commit')
                @if($batch->invalid_rows === 0)
                    <form action="{{ route('admin.impor.commit', $batch) }}" method="POST" class="inline">
                        @csrf
                        <x-ui.button type="submit" variant="primary">Commit ke Database</x-ui.button>
                    </form>
                @endif
            @endcan
        @elseif($batch->status === \App\Enums\ImportBatchStatus::Committed)
            @can('imports.rollback')
                <form action="{{ route('admin.impor.rollback', $batch) }}" method="POST" class="inline">
                    @csrf
                    <x-ui.button type="submit" variant="danger" size="sm">Rollback Batch Ini</x-ui.button>
                </form>
            @endcan
        @endif
    </div>
</div>

{{-- Tabel Preview Baris Staging --}}
<div class="overflow-hidden rounded-lg border border-line bg-white">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                <tr>
                    <th class="px-4 py-3 border-b border-line">Baris</th>
                    <th class="px-4 py-3 border-b border-line">Aksi</th>
                    <th class="px-4 py-3 border-b border-line">Data Ternormalisasi / Mentah</th>
                    <th class="px-4 py-3 border-b border-line">Hasil Validasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach($stagingRows as $row)
                    <tr class="{{ $row->row_status === 'invalid' ? 'bg-semantic-danger-bg/60' : '' }}">
                        <td class="px-4 py-3 font-mono text-xs tabular-nums text-ink">{{ $row->row_number }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded px-2 py-0.5 text-xs font-semibold uppercase {{ $row->row_status === 'invalid' ? 'bg-semantic-danger-bg text-semantic-danger-text' : 'bg-brand-mist text-brand-forest' }}">
                                {{ $row->row_action }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-ink">
                            {{ json_encode($row->normalized_data_json ?: $row->raw_data_json, JSON_UNESCAPED_UNICODE) }}
                        </td>
                        <td class="px-4 py-3 text-xs">
                            @if($row->row_status === 'valid')
                                <span class="font-medium text-semantic-success-text">Valid</span>
                            @else
                                <ul class="list-disc pl-4 text-semantic-danger-text space-y-0.5">
                                    @foreach($row->validation_errors_json ?? [] as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-5 pb-5"><x-ui.pagination :paginator="$stagingRows" /></div>
</div>
@endsection
