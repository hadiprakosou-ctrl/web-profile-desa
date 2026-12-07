<?php

namespace App\Services\Import;

use App\Enums\ImportDatasetKey;
use App\Models\ImportBatch;
use App\Models\ImportTemplate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OfficialTemplateExporter
{
    public function downloadTemplate(ImportDatasetKey $datasetKey, string $format = 'xlsx'): StreamedResponse
    {
        $template = ImportTemplate::query()
            ->where('dataset_key', $datasetKey->value)
            ->where('is_active', true)
            ->firstOrFail();

        $columns = array_keys($template->schema_json['columns'] ?? []);
        $sampleRow = $template->schema_json['sample_row'] ?? [];

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template');
        $sheet->fromArray($columns, null, 'A1');

        if ($sampleRow !== []) {
            $safeSample = array_map(
                fn ($cell) => SpreadsheetImportReader::escapeSpreadsheetCell((string) $cell),
                $sampleRow
            );
            $sheet->fromArray($safeSample, null, 'A2');
        }

        $filename = "template_{$datasetKey->value}_v{$template->template_version}.{$format}";

        return response()->streamDownload(function () use ($spreadsheet, $format): void {
            if ($format === 'csv') {
                $writer = new Csv($spreadsheet);
                $writer->setUseBOM(true);
            } else {
                $writer = new Xlsx($spreadsheet);
            }
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => $format === 'csv'
                ? 'text/csv; charset=UTF-8'
                : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadErrorReport(ImportBatch $batch): StreamedResponse
    {
        $filename = "laporan_galat_batch_{$batch->id}.csv";

        return response()->streamDownload(function () use ($batch): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Baris', 'Status', 'Aksi', 'Pesan Galat', 'Data Mentah']);

            $batch->stagingRows()
                ->where('row_status', 'invalid')
                ->chunk(200, function ($rows) use ($handle): void {
                    foreach ($rows as $row) {
                        $errors = implode(' | ', $row->validation_errors_json ?? []);
                        $rawText = json_encode($row->raw_data_json, JSON_UNESCAPED_UNICODE);

                        fputcsv($handle, [
                            $row->row_number,
                            $row->row_status,
                            $row->row_action,
                            SpreadsheetImportReader::escapeSpreadsheetCell($errors),
                            SpreadsheetImportReader::escapeSpreadsheetCell($rawText ?: ''),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
