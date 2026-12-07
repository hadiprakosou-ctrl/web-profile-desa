<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ImportBatchStatus;
use App\Enums\ImportDatasetKey;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UploadImportFileRequest;
use App\Models\ImportBatch;
use App\Models\ImportTemplate;
use App\Services\AuditLogService;
use App\Services\Import\DatasetValidatorService;
use App\Services\Import\ImportCommitService;
use App\Services\Import\ImportRollbackService;
use App\Services\Import\OfficialTemplateExporter;
use App\Services\Import\SpreadsheetImportReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    public function __construct(
        private readonly SpreadsheetImportReader $reader,
        private readonly DatasetValidatorService $validator,
        private readonly ImportCommitService $committer,
        private readonly ImportRollbackService $rollbacker,
        private readonly OfficialTemplateExporter $exporter,
        private readonly AuditLogService $audit,
    ) {}

    public function index(): View
    {
        $datasets = ImportDatasetKey::cases();
        $batches = ImportBatch::query()
            ->with(['uploader', 'committer'])
            ->latest()
            ->paginate(12);

        return view('admin.impor.index', compact('datasets', 'batches'));
    }

    public function downloadTemplate(string $datasetKey, Request $request): StreamedResponse
    {
        $dataset = ImportDatasetKey::from($datasetKey);
        $format = $request->query('format') === 'csv' ? 'csv' : 'xlsx';

        return $this->exporter->downloadTemplate($dataset, $format);
    }

    public function upload(UploadImportFileRequest $request): RedirectResponse
    {
        $dataset = ImportDatasetKey::from($request->validated('dataset_key'));

        try {
            $batch = $this->reader->stageUploadedFile(
                file: $request->file('file'),
                datasetKey: $dataset,
                duplicatePolicy: $request->validated('duplicate_policy'),
                uploadedById: (int) Auth::guard('admin')->id(),
            );
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.impor.index')
                ->withErrors(['file' => $e->getMessage()]);
        }

        $this->audit->record(
            action: 'import_upload',
            entityType: 'import_batches',
            entityId: $batch->id,
            summary: "Mengunggah file impor {$batch->source_filename} ({$dataset->value}, {$batch->total_rows} baris)",
        );

        return redirect()->route('admin.impor.mapping', $batch);
    }

    public function mapping(ImportBatch $batch): View
    {
        $template = ImportTemplate::query()
            ->where('dataset_key', $batch->dataset_key->value)
            ->where('is_active', true)
            ->firstOrFail();

        $firstRow = $batch->stagingRows()->first();
        $sampleRowData = $firstRow?->raw_data_json ?? [];
        $sourceHeaders = array_keys($sampleRowData);
        $targetFields = $template->schema_json['columns'] ?? [];

        // Auto-match mapping awal berdasarkan kesamaan nama header atau sinonim umum Excel/CSV Indonesia
        $aliases = [
            'tahun' => ['tahun', 'thn', 'year', 'tahun_data', 'periode_tahun'],
            'periode' => ['periode', 'period', 'semester', 'triwulan', 'bulan', 'jenis_periode', 'kode_periode'],
            'tanggal_data' => ['tanggal_data', 'tanggal', 'tgl_data', 'tgl', 'cut_off', 'tanggal_cutoff', 'date'],
            'total_penduduk' => ['total_penduduk', 'jumlah_penduduk', 'penduduk', 'total_jiwa', 'jumlah_jiwa', 'jiwa', 'total'],
            'laki_laki' => ['laki_laki', 'laki', 'lk', 'pria', 'jumlah_laki_laki', 'jumlah_lk', 'male'],
            'perempuan' => ['perempuan', 'pr', 'wanita', 'jumlah_perempuan', 'jumlah_pr', 'female'],
            'jumlah_kk' => ['jumlah_kk', 'kk', 'kepala_keluarga', 'total_kk', 'jumlah_kepala_keluarga', 'households'],
            'sumber' => ['sumber', 'sumber_data', 'source', 'referensi'],
            'catatan_indikator' => ['catatan_indikator', 'catatan', 'keterangan', 'notes'],
            'dimensi' => ['dimensi', 'dimension', 'aspek', 'bidang', 'jenis_data', 'kelompok_data'],
            'kategori' => ['kategori', 'category', 'category_name', 'kelompok', 'uraian', 'nama_kategori', 'nama_kelompok', 'label'],
            'jumlah' => ['jumlah', 'count', 'nilai', 'total', 'angka', 'populasi', 'banyaknya', 'jumlah_jiwa'],
            'urutan' => ['urutan', 'sort', 'sort_order', 'no', 'nomor', 'order'],
            'kode_wilayah' => ['kode_wilayah', 'unit_code', 'kode', 'wilayah_kode'],
            'nama' => ['nama', 'name', 'judul', 'title', 'nama_usaha'],
        ];

        $autoMapping = $batch->mapping_json ?? [];
        if ($autoMapping === []) {
            $normalizedHeaders = [];
            foreach ($sourceHeaders as $header) {
                $normalizedHeaders[$header] = $this->reader->normalizeHeaderName($header);
            }

            foreach (array_keys($targetFields) as $target) {
                $matched = collect($sourceHeaders)->first(
                    fn (string $h) => ($normalizedHeaders[$h] ?? '') === $target
                );

                if ($matched === null && isset($aliases[$target])) {
                    $matched = collect($sourceHeaders)->first(
                        fn (string $h) => in_array($normalizedHeaders[$h] ?? '', $aliases[$target], true)
                    );
                }

                $autoMapping[$target] = $matched ?? '';
            }
        }

        return view('admin.impor.mapping', compact('batch', 'targetFields', 'sourceHeaders', 'autoMapping', 'sampleRowData'));
    }

    public function validateAndPreview(Request $request, ImportBatch $batch): RedirectResponse
    {
        if (in_array($batch->status, [ImportBatchStatus::Committed, ImportBatchStatus::RolledBack, ImportBatchStatus::Cancelled], true)) {
            return redirect()->route('admin.impor.preview', $batch);
        }

        $validated = $request->validate([
            'mapping' => ['required', 'array'],
            'mapping.*' => ['nullable', 'string', 'max:120'],
            'duplicate_policy' => ['required', 'in:skip,update'],
        ]);

        $this->validator->validateBatch(
            batch: $batch,
            columnMapping: $validated['mapping'],
            duplicatePolicy: $validated['duplicate_policy'],
        );

        return redirect()->route('admin.impor.preview', $batch);
    }

    public function preview(ImportBatch $batch): View
    {
        $stagingRows = $batch->stagingRows()->paginate(25);
        $actionCounts = [
            'insert' => $batch->stagingRows()->where('row_action', 'insert')->count(),
            'update' => $batch->stagingRows()->where('row_action', 'update')->count(),
            'skip' => $batch->stagingRows()->where('row_action', 'skip')->count(),
            'error' => $batch->stagingRows()->where('row_action', 'error')->count(),
        ];

        return view('admin.impor.preview', compact('batch', 'stagingRows', 'actionCounts'));
    }

    public function downloadErrors(ImportBatch $batch): StreamedResponse
    {
        return $this->exporter->downloadErrorReport($batch);
    }

    public function commit(ImportBatch $batch): RedirectResponse
    {
        try {
            $batch = $this->committer->commit($batch, (int) Auth::guard('admin')->id());
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.impor.preview', $batch)
                ->withErrors(['commit' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.impor.preview', $batch)
            ->with('success', "Commit impor selesai: {$batch->inserted_rows} ditambah, {$batch->updated_rows} diperbarui, {$batch->skipped_rows} dilewati. Data hasil impor masuk antrean review sebelum tayang publik.");
    }

    public function rollback(ImportBatch $batch): RedirectResponse
    {
        try {
            $this->rollbacker->rollback($batch);
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.impor.preview', $batch)
                ->withErrors(['rollback' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.impor.preview', $batch)
            ->with('success', "Batch impor #{$batch->id} berhasil di-rollback dengan aman.");
    }

    public function cancel(ImportBatch $batch): RedirectResponse
    {
        if (in_array($batch->status, [ImportBatchStatus::Committed, ImportBatchStatus::RolledBack], true)) {
            return redirect()->route('admin.impor.preview', $batch);
        }

        $batch->update(['status' => ImportBatchStatus::Cancelled->value]);

        return redirect()
            ->route('admin.impor.index')
            ->with('success', "Batch impor #{$batch->id} dibatalkan.");
    }
}
