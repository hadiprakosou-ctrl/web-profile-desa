<?php

namespace App\Services\Import;

use App\Enums\ImportBatchStatus;
use App\Enums\ImportDatasetKey;
use App\Models\ImportBatch;
use App\Models\ImportStagingRow;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use RuntimeException;
use ZipArchive;

class SpreadsheetImportReader
{
    public function stageUploadedFile(
        UploadedFile $file,
        ImportDatasetKey $datasetKey,
        string $duplicatePolicy,
        int $uploadedById,
    ): ImportBatch {
        $extension = strtolower($file->getClientOriginalExtension());
        $allowed = config('desa.import.allowed_extensions', ['xlsx', 'csv']);

        if (! in_array($extension, $allowed, true)) {
            throw new InvalidArgumentException('Format file tidak didukung. Hanya file .xlsx dan .csv (UTF-8) yang diizinkan; format lama .xls dan bermakro (.xlsm) ditolak.');
        }

        $maxKb = (int) config('desa.import.max_file_kb', 2048);
        if (($file->getSize() / 1024) > $maxKb) {
            throw new InvalidArgumentException("Ukuran berkas melebihi batas maksimal {$maxKb} KB.");
        }

        $realUploadPath = $file->getRealPath();
        if ($realUploadPath === false) {
            throw new InvalidArgumentException('Berkas unggahan tidak valid.');
        }

        $detectedMime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($realUploadPath);
        if ($extension === 'xlsx') {
            $allowedXlsxMimes = [
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/zip',
                'application/octet-stream',
            ];
            if (! in_array($detectedMime, $allowedXlsxMimes, true)) {
                throw new InvalidArgumentException('Isi berkas .xlsx tidak valid.');
            }
            $this->assertSafeXlsxArchive($realUploadPath);
        } else {
            $allowedCsvMimes = [
                'text/plain',
                'text/csv',
                'application/csv',
                'text/x-csv',
                'application/vnd.ms-excel',
            ];
            if (! in_array($detectedMime, $allowedCsvMimes, true)) {
                throw new InvalidArgumentException('Isi berkas .csv tidak valid.');
            }
        }

        $storedName = Str::uuid()->toString().'.'.$extension;
        $directory = config('desa.storage.imports_dir', 'imports').'/'.now()->format('Y/m');
        $storagePath = $file->storeAs($directory, $storedName, 'private');

        if ($storagePath === false) {
            throw new RuntimeException('Gagal menyimpan file unggahan ke penyimpanan privat.');
        }

        $fullPath = Storage::disk('private')->path($storagePath);

        try {
            $parsed = $this->readHeadersAndRows($fullPath, $extension);
        } catch (\Throwable $e) {
            Storage::disk('private')->delete($storagePath);
            throw $e;
        }

        return DB::transaction(function () use ($datasetKey, $file, $storagePath, $uploadedById, $duplicatePolicy, $parsed): ImportBatch {
            $batch = ImportBatch::query()->create([
                'dataset_key' => $datasetKey->value,
                'source_filename' => mb_substr($file->getClientOriginalName(), 0, 255),
                'source_storage_path' => $storagePath,
                'uploaded_by' => $uploadedById,
                'status' => ImportBatchStatus::Uploaded->value,
                'duplicate_policy' => $datasetKey->allowsUpdateDuplicate() ? $duplicatePolicy : 'skip',
                'total_rows' => count($parsed['rows']),
            ]);

            $chunkSize = max(50, (int) config('desa.import.chunk_size', 200));
            foreach (array_chunk($parsed['rows'], $chunkSize) as $chunk) {
                $payload = [];
                foreach ($chunk as $row) {
                    $payload[] = [
                        'batch_id' => $batch->id,
                        'row_number' => $row['row_number'],
                        'raw_data_json' => json_encode($row['data'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'row_action' => 'error',
                        'row_status' => 'invalid',
                    ];
                }
                ImportStagingRow::query()->insert($payload);
            }

            return $batch;
        });
    }

    /**
     * @return array{headers: array<int, string>, rows: array<int, array{row_number: int, data: array<string, mixed>}>}
     */
    private function readHeadersAndRows(string $fullPath, string $extension): array
    {
        $reader = IOFactory::createReader($extension === 'csv' ? 'Csv' : 'Xlsx');
        $reader->setReadDataOnly(true);

        if (method_exists($reader, 'setInputEncoding')) {
            $reader->setInputEncoding('UTF-8');
        }

        if ($extension === 'xlsx') {
            $sheetInfo = $reader->listWorksheetInfo($fullPath);
            if (count($sheetInfo) > 5) {
                throw new InvalidArgumentException('File Excel memiliki terlalu banyak sheet (maksimal 5 sheet).');
            }
        }

        $maxRows = (int) config('desa.import.max_rows', 2000);
        $reader->setReadFilter(new class($maxRows + 2) implements IReadFilter
        {
            public function __construct(private readonly int $limit) {}

            public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
            {
                return $row <= $this->limit;
            }
        });

        $spreadsheet = $reader->load($fullPath);
        $worksheet = $spreadsheet->getSheet(0);
        $highestColumn = $worksheet->getHighestDataColumn();
        $highestRow = $worksheet->getHighestDataRow();

        if ($highestRow < 2) {
            $spreadsheet->disconnectWorksheets();
            throw new InvalidArgumentException('File tidak memiliki baris data (minimal berisi 1 baris header dan 1 baris data).');
        }

        if (($highestRow - 1) > $maxRows) {
            $spreadsheet->disconnectWorksheets();
            throw new InvalidArgumentException("Jumlah baris melebihi batas maksimal {$maxRows} baris per batch unggahan.");
        }

        $headerRows = $worksheet->rangeToArray("A1:{$highestColumn}1", null, false, false, false);
        $rawHeaders = $headerRows[0] ?? [];
        $headers = [];
        $forbiddenHeaders = config('desa.import.forbidden_headers', []);

        foreach ($rawHeaders as $idx => $cell) {
            $cleanHeader = trim((string) $cell);
            if ($cleanHeader === '') {
                continue;
            }

            $normalized = $this->normalizeHeaderName($cleanHeader);
            if (in_array($normalized, $forbiddenHeaders, true)) {
                $spreadsheet->disconnectWorksheets();
                throw new InvalidArgumentException("Impor ditolak otomatis sesuai kebijakan privasi Phase 1: ditemukan kolom terlarang '{$cleanHeader}'. Data individu (NIK/KK/tanggal lahir/bansos) tidak diizinkan.");
            }

            $headers[$idx] = $cleanHeader;
        }

        if ($headers === []) {
            $spreadsheet->disconnectWorksheets();
            throw new InvalidArgumentException('Baris header pada file kosong atau tidak dapat dibaca.');
        }

        $rows = [];
        $chunkSize = max(50, (int) config('desa.import.chunk_size', 200));

        for ($startRow = 2; $startRow <= $highestRow; $startRow += $chunkSize) {
            $endRow = min($startRow + $chunkSize - 1, $highestRow);
            $chunkRows = $worksheet->rangeToArray("A{$startRow}:{$highestColumn}{$endRow}", null, false, false, false);

            foreach ($chunkRows as $offset => $rowValues) {
                $rowNumber = $startRow + $offset;
                $assoc = [];
                $hasNonEmpty = false;

                foreach ($headers as $colIdx => $headerName) {
                    $val = $rowValues[$colIdx] ?? null;
                    $stringVal = is_scalar($val) ? trim((string) $val) : '';
                    if ($stringVal !== '') {
                        $hasNonEmpty = true;
                    }
                    $assoc[$headerName] = $stringVal !== '' ? $stringVal : null;
                }

                if ($hasNonEmpty) {
                    $rows[] = [
                        'row_number' => $rowNumber,
                        'data' => $assoc,
                    ];
                }
            }
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        if ($rows === []) {
            throw new InvalidArgumentException('Tidak ada baris data berisi yang ditemukan setelah header.');
        }

        return [
            'headers' => array_values($headers),
            'rows' => $rows,
        ];
    }

    private function assertSafeXlsxArchive(string $filePath): void
    {
        if (! class_exists(ZipArchive::class)) {
            return;
        }

        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new InvalidArgumentException('Berkas .xlsx rusak atau bukan arsip spreadsheet yang valid.');
        }

        $maxUncompressedBytes = 25 * 1024 * 1024;
        $totalUncompressed = 0;

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat)) {
                    continue;
                }

                $entryName = str_replace('\\', '/', (string) ($stat['name'] ?? ''));
                if ($entryName === '' || str_starts_with($entryName, '/') || preg_match('#(^|/)\.\.(/|$)#', $entryName) === 1) {
                    throw new InvalidArgumentException('Struktur arsip .xlsx tidak valid.');
                }

                $totalUncompressed += max(0, (int) ($stat['size'] ?? 0));
                if ($totalUncompressed > $maxUncompressedBytes) {
                    throw new InvalidArgumentException('Ukuran konten terdekompresi berkas .xlsx melebihi batas aman 25 MB.');
                }
            }
        } finally {
            $zip->close();
        }
    }

    public function normalizeHeaderName(string $header): string
    {
        $lower = mb_strtolower(trim($header));
        $snake = preg_replace('/[^a-z0-9]+/u', '_', $lower) ?? '';

        return trim($snake, '_');
    }

    public static function escapeSpreadsheetCell(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (preg_match('/^[=+\-@]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
