<?php

namespace App\Services\Import;

use App\Enums\AdministrativeUnitType;
use App\Enums\DemographicDimension;
use App\Enums\ImportBatchStatus;
use App\Enums\ImportDatasetKey;
use App\Models\AdministrativeUnit;
use App\Models\BusinessCategory;
use App\Models\BusinessProduct;
use App\Models\BusinessProfile;
use App\Models\DemographicBreakdown;
use App\Models\DemographicSnapshot;
use App\Models\ImportBatch;
use App\Models\OrganizationalPosition;
use App\Models\PotentialCategory;
use App\Models\VillageOfficial;
use App\Models\VillagePotential;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class DatasetValidatorService
{
    public function validateBatch(ImportBatch $batch, array $columnMapping, string $duplicatePolicy): ImportBatch
    {
        $dataset = $batch->dataset_key;
        $effectivePolicy = $dataset->allowsUpdateDuplicate() ? $duplicatePolicy : 'skip';

        $validCount = 0;
        $invalidCount = 0;
        $seenKeys = [];
        $pendingUnits = [];

        DB::transaction(function () use ($batch, $dataset, $columnMapping, $effectivePolicy, &$validCount, &$invalidCount, &$seenKeys, &$pendingUnits): void {
            $batch->update([
                'status' => ImportBatchStatus::Validating->value,
                'mapping_json' => $columnMapping,
                'duplicate_policy' => $effectivePolicy,
            ]);

            $batch->stagingRows()->chunkById(200, function ($rows) use ($dataset, $columnMapping, $effectivePolicy, &$validCount, &$invalidCount, &$seenKeys, &$pendingUnits): void {
                foreach ($rows as $row) {
                    $mapped = $this->applyMapping($row->raw_data_json ?? [], $columnMapping);
                    [$errors, $normalized, $uniqueKey, $existingRecord] = $this->validateRow($dataset, $mapped, $pendingUnits);

                    if ($errors === [] && $uniqueKey !== null) {
                        if (isset($seenKeys[$uniqueKey])) {
                            $errors[] = "Duplikasi kunci dalam file yang sama (sudah muncul pada baris {$seenKeys[$uniqueKey]}).";
                        } else {
                            $seenKeys[$uniqueKey] = $row->row_number;
                        }
                    }

                    if ($errors === [] && $dataset === ImportDatasetKey::AdministrativeUnits && ! empty($normalized['unit_code'])) {
                        $pendingUnits[$normalized['unit_code']] = $normalized['unit_type'];
                    }

                    if ($errors !== []) {
                        $row->update([
                            'normalized_data_json' => $normalized ?: null,
                            'validation_errors_json' => $errors,
                            'row_action' => 'error',
                            'row_status' => 'invalid',
                        ]);
                        $invalidCount++;

                        continue;
                    }

                    $rowAction = 'insert';
                    if ($existingRecord) {
                        if ($dataset === ImportDatasetKey::DemographicSnapshots) {
                            $row->update([
                                'normalized_data_json' => $normalized,
                                'validation_errors_json' => ['Periode statistik ini sudah ada. Periode lama tidak boleh ditimpa secara diam-diam oleh impor.'],
                                'row_action' => 'error',
                                'row_status' => 'invalid',
                            ]);
                            $invalidCount++;

                            continue;
                        }

                        $rowAction = $effectivePolicy === 'update' ? 'update' : 'skip';
                    }

                    $row->update([
                        'normalized_data_json' => $normalized,
                        'validation_errors_json' => null,
                        'row_action' => $rowAction,
                        'row_status' => 'valid',
                    ]);
                    $validCount++;
                }
            });

            $batch->update([
                'status' => ImportBatchStatus::Preview->value,
                'valid_rows' => $validCount,
                'invalid_rows' => $invalidCount,
            ]);
        });

        return $batch->fresh();
    }

    /**
     * @param  array<string, mixed>  $rawRow
     * @param  array<string, string>  $columnMapping  targetKey => sourceHeader
     * @return array<string, ?string>
     */
    private function applyMapping(array $rawRow, array $columnMapping): array
    {
        $result = [];
        foreach ($columnMapping as $targetField => $sourceHeader) {
            if ($sourceHeader === '' || $sourceHeader === null) {
                $result[$targetField] = null;

                continue;
            }
            $value = $rawRow[$sourceHeader] ?? null;
            $result[$targetField] = $value !== null ? trim((string) $value) : null;
        }

        return $result;
    }

    /**
     * @return array{0: array<int, string>, 1: array<string, mixed>, 2: ?string, 3: bool}
     */
    private function validateRow(ImportDatasetKey $dataset, array $data, array $pendingUnits = []): array
    {
        return match ($dataset) {
            ImportDatasetKey::DemographicSnapshots => $this->validateDemographicSnapshot($data),
            ImportDatasetKey::DemographicBreakdowns => $this->validateDemographicBreakdown($data),
            ImportDatasetKey::AdministrativeUnits => $this->validateAdministrativeUnit($data, $pendingUnits),
            ImportDatasetKey::VillageOfficials => $this->validateVillageOfficial($data),
            ImportDatasetKey::BusinessProfiles => $this->validateBusinessProfile($data),
            ImportDatasetKey::BusinessProducts => $this->validateBusinessProduct($data),
            ImportDatasetKey::VillagePotentials => $this->validateVillagePotential($data),
        };
    }

    private function validateDemographicSnapshot(array $data): array
    {
        $errors = [];
        $year = $this->parseNonNegativeInt($data['tahun'] ?? null);
        $periodKey = Str::slug((string) ($data['periode'] ?? ''), '_');
        $date = $this->parseDate($data['tanggal_data'] ?? null);
        $source = trim((string) ($data['sumber'] ?? ''));

        if ($year === null || $year < 1990 || $year > 2100) {
            $errors[] = 'Kolom tahun wajib angka tahun valid (1990 hingga 2100).';
        }
        if ($periodKey === '') {
            $errors[] = 'Kolom periode wajib diisi (misal: semester_1).';
        }
        if ($date === null) {
            $errors[] = 'Kolom tanggal_data wajib berformat YYYY-MM-DD valid.';
        }
        if ($source === '') {
            $errors[] = 'Kolom sumber wajib diisi.';
        }

        $popTotal = $this->parseOptionalNonNegativeInt($data['total_penduduk'] ?? null, 'total_penduduk', $errors);
        $male = $this->parseOptionalNonNegativeInt($data['laki_laki'] ?? null, 'laki_laki', $errors);
        $female = $this->parseOptionalNonNegativeInt($data['perempuan'] ?? null, 'perempuan', $errors);
        $households = $this->parseOptionalNonNegativeInt($data['jumlah_kk'] ?? null, 'jumlah_kk', $errors);

        if ($popTotal !== null && $male !== null && $female !== null && ($male + $female) > $popTotal) {
            $errors[] = 'Jumlah laki_laki + perempuan melebihi total_penduduk.';
        }

        $uniqueKey = ($year !== null && $periodKey !== '') ? "{$year}|{$periodKey}" : null;
        $exists = $uniqueKey !== null
            ? DemographicSnapshot::query()->where('period_year', $year)->where('period_key', $periodKey)->exists()
            : false;

        $normalized = [
            'period_year' => $year,
            'period_key' => $periodKey,
            'period_date' => $date,
            'population_total' => $popTotal,
            'male_total' => $male,
            'female_total' => $female,
            'household_total' => $households,
            'source_note' => mb_substr($source, 0, 255),
            'indicator_notes' => ($data['catatan_indikator'] ?? null) ?: null,
        ];

        return [$errors, $normalized, $uniqueKey, $exists];
    }

    private function validateDemographicBreakdown(array $data): array
    {
        $errors = [];
        $year = $this->parseNonNegativeInt($data['tahun'] ?? null);
        $periodKey = Str::slug((string) ($data['periode'] ?? ''), '_');
        $dimension = $this->normalizeDemographicDimension((string) ($data['dimensi'] ?? ''));
        $categoryName = trim((string) ($data['kategori'] ?? ''));
        $count = $this->parseNonNegativeInt($data['jumlah'] ?? null);
        $sortOrder = $this->parseNonNegativeInt($data['urutan'] ?? '0') ?? 0;

        $snapshot = ($year !== null && $periodKey !== '')
            ? DemographicSnapshot::query()->where('period_year', $year)->where('period_key', $periodKey)->first()
            : null;

        if (! $snapshot) {
            $errors[] = "Snapshot statistik untuk tahun {$year} periode '{$periodKey}' belum ada. Impor/buat snapshot terlebih dahulu.";
        }
        if (DemographicDimension::tryFrom($dimension) === null) {
            $errors[] = 'Kolom dimensi harus salah satu dari: age_group, education, occupation, region.';
        }
        if ($categoryName === '') {
            $errors[] = 'Kolom kategori rincian wajib diisi.';
        }
        if ($count === null) {
            $errors[] = 'Kolom jumlah wajib berupa bilangan bulat non-negatif.';
        }

        $unitId = null;
        $unitCode = strtoupper(trim((string) ($data['kode_wilayah'] ?? '')));
        if ($unitCode !== '') {
            $unit = AdministrativeUnit::query()->where('unit_code', $unitCode)->first();
            if (! $unit) {
                $errors[] = "Kode wilayah '{$unitCode}' tidak ditemukan.";
            } else {
                $unitId = $unit->id;
            }
        }

        $uniqueKey = ($snapshot && $dimension !== '' && $categoryName !== '')
            ? "{$snapshot->id}|{$dimension}|".mb_strtolower($categoryName)
            : null;

        $exists = $snapshot && $dimension !== '' && $categoryName !== ''
            ? DemographicBreakdown::query()
                ->where('snapshot_id', $snapshot->id)
                ->where('dimension', $dimension)
                ->where('category_name', $categoryName)
                ->exists()
            : false;

        $normalized = [
            'snapshot_id' => $snapshot?->id,
            'dimension' => $dimension,
            'category_name' => mb_substr($categoryName, 0, 120),
            'administrative_unit_id' => $unitId,
            'population_count' => $count,
            'sort_order' => $sortOrder,
        ];

        return [$errors, $normalized, $uniqueKey, $exists];
    }

    private function validateAdministrativeUnit(array $data, array $pendingUnits = []): array
    {
        $errors = [];
        $unitType = strtoupper(trim((string) ($data['jenis_wilayah'] ?? '')));
        $unitCode = strtoupper(trim((string) ($data['kode'] ?? '')));
        $unitName = trim((string) ($data['nama'] ?? ''));
        $parentCode = strtoupper(trim((string) ($data['kode_induk'] ?? '')));
        $sortOrder = $this->parseNonNegativeInt($data['urutan'] ?? '0') ?? 0;

        if (AdministrativeUnitType::tryFrom($unitType) === null) {
            $errors[] = 'jenis_wilayah harus DUSUN, RW, atau RT.';
        }
        if ($unitCode === '') {
            $errors[] = 'Kolom kode unit wilayah wajib diisi.';
        }
        if ($unitName === '') {
            $errors[] = 'Kolom nama wilayah wajib diisi.';
        }

        $parentId = null;
        if ($unitType === 'DUSUN' && $parentCode !== '') {
            $errors[] = 'Unit DUSUN tidak boleh memiliki kode_induk.';
        } elseif (in_array($unitType, ['RW', 'RT'], true)) {
            if ($parentCode === '') {
                $errors[] = "Unit {$unitType} wajib memiliki kode_induk.";
            } else {
                $parent = AdministrativeUnit::query()->where('unit_code', $parentCode)->first();
                $pendingType = $pendingUnits[$parentCode] ?? null;

                if (! $parent && ! $pendingType) {
                    $errors[] = "Kode induk '{$parentCode}' belum terdaftar di database.";
                } else {
                    $resolvedParentType = $parent ? $parent->unit_type->value : $pendingType;
                    if ($unitType === 'RW' && $resolvedParentType !== AdministrativeUnitType::Dusun->value) {
                        $errors[] = 'Induk dari RW harus bertipe DUSUN.';
                    } elseif ($unitType === 'RT' && $resolvedParentType !== AdministrativeUnitType::Rw->value) {
                        $errors[] = 'Induk dari RT harus bertipe RW.';
                    } else {
                        $parentId = $parent?->id;
                    }
                }
            }
        }

        $uniqueKey = $unitCode !== '' ? $unitCode : null;
        $exists = $unitCode !== '' ? AdministrativeUnit::query()->where('unit_code', $unitCode)->exists() : false;

        $normalized = [
            'parent_id' => $parentId,
            'parent_code' => $parentCode !== '' ? $parentCode : null,
            'unit_type' => $unitType,
            'unit_code' => mb_substr($unitCode, 0, 30),
            'unit_name' => mb_substr($unitName, 0, 120),
            'head_name' => ($data['nama_kepala_wilayah'] ?? null) ? mb_substr(trim((string) $data['nama_kepala_wilayah']), 0, 150) : null,
            'head_name_public' => $this->parseBoolean($data['publikasikan_nama_kepala'] ?? 'tidak'),
            'sort_order' => $sortOrder,
        ];

        return [$errors, $normalized, $uniqueKey, $exists];
    }

    private function validateVillageOfficial(array $data): array
    {
        $errors = [];
        $name = trim((string) ($data['nama'] ?? ''));
        $posCode = strtoupper(trim((string) ($data['kode_jabatan'] ?? '')));
        $termStart = ($data['periode_mulai'] ?? null) ? $this->parseDate($data['periode_mulai']) : null;
        $termEnd = ($data['periode_selesai'] ?? null) ? $this->parseDate($data['periode_selesai']) : null;
        $order = $this->parseNonNegativeInt($data['urutan_tampil'] ?? '0') ?? 0;

        if ($name === '') {
            $errors[] = 'Kolom nama perangkat wajib diisi.';
        }

        $position = $posCode !== '' ? OrganizationalPosition::query()->where('position_code', $posCode)->first() : null;
        if (! $position) {
            $errors[] = "Kode jabatan '{$posCode}' tidak ditemukan pada struktur organisasi.";
        }

        if (($data['periode_mulai'] ?? null) && $termStart === null) {
            $errors[] = 'Format periode_mulai tidak valid (gunakan YYYY-MM-DD).';
        }
        if (($data['periode_selesai'] ?? null) && $termEnd === null) {
            $errors[] = 'Format periode_selesai tidak valid (gunakan YYYY-MM-DD).';
        }

        $uniqueKey = ($position && $name !== '') ? "{$position->id}|".mb_strtolower($name) : null;
        $exists = ($position && $name !== '')
            ? VillageOfficial::query()->where('position_id', $position->id)->where('name', $name)->exists()
            : false;

        $normalized = [
            'position_id' => $position?->id,
            'name' => mb_substr($name, 0, 150),
            'term_start' => $termStart,
            'term_end' => $termEnd,
            'display_order' => $order,
        ];

        return [$errors, $normalized, $uniqueKey, $exists];
    }

    private function validateBusinessProfile(array $data): array
    {
        $errors = [];
        $code = trim((string) ($data['kode_usaha'] ?? '')) ?: null;
        $name = trim((string) ($data['nama_usaha'] ?? ''));
        $categoryName = trim((string) ($data['kategori'] ?? ''));
        $owner = trim((string) ($data['nama_pemilik'] ?? ''));
        $dusunCode = strtoupper(trim((string) ($data['kode_dusun'] ?? '')));
        $consentRaw = strtolower(trim((string) ($data['izin_kontak_publik'] ?? '')));

        if ($name === '') {
            $errors[] = 'Kolom nama_usaha wajib diisi.';
        }
        if ($owner === '') {
            $errors[] = 'Kolom nama_pemilik wajib diisi.';
        }

        $category = $categoryName !== ''
            ? BusinessCategory::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($categoryName)])->first()
            : null;
        if (! $category) {
            $errors[] = "Kategori usaha '{$categoryName}' belum terdaftar.";
        }

        $unit = $dusunCode !== '' ? AdministrativeUnit::query()->where('unit_code', $dusunCode)->first() : null;
        if (! $unit) {
            $errors[] = "Kode dusun/wilayah '{$dusunCode}' tidak ditemukan.";
        }

        if ($consentRaw === '') {
            $errors[] = 'Kolom izin_kontak_publik wajib diisi (ya/tidak).';
        }
        $consent = $this->parseBoolean($consentRaw);
        $phone = trim((string) ($data['kontak_bisnis'] ?? '')) ?: null;

        $slug = Str::slug($name);
        $uniqueKey = $code ? 'code:'.mb_strtolower($code) : ($slug !== '' ? 'slug:'.$slug : null);
        $exists = $code
            ? BusinessProfile::withTrashed()->where('business_code', $code)->exists()
            : ($slug !== '' && BusinessProfile::withTrashed()->where('slug', $slug)->exists());

        $normalized = [
            'category_id' => $category?->id,
            'business_code' => $code ? mb_substr($code, 0, 50) : null,
            'business_name' => mb_substr($name, 0, 180),
            'slug' => $slug,
            'description' => ($data['deskripsi'] ?? null) ? strip_tags(trim((string) $data['deskripsi'])) : null,
            'owner_display_name' => mb_substr($owner, 0, 120),
            'administrative_unit_id' => $unit?->id,
            'public_phone' => $consent && $phone ? mb_substr($phone, 0, 40) : null,
            'public_contact_consent' => $consent,
            'consent_note' => ($data['catatan_izin'] ?? null) ? mb_substr(trim((string) $data['catatan_izin']), 0, 255) : null,
        ];

        return [$errors, $normalized, $uniqueKey, $exists];
    }

    private function validateBusinessProduct(array $data): array
    {
        $errors = [];
        $businessKey = trim((string) ($data['kode_atau_nama_usaha'] ?? ''));
        $productName = trim((string) ($data['nama_produk'] ?? ''));

        if ($businessKey === '') {
            $errors[] = 'Kolom kode_atau_nama_usaha wajib diisi.';
        }
        if ($productName === '') {
            $errors[] = 'Kolom nama_produk wajib diisi.';
        }

        $business = $businessKey !== ''
            ? BusinessProfile::query()
                ->where('business_code', $businessKey)
                ->orWhereRaw('LOWER(business_name) = ?', [mb_strtolower($businessKey)])
                ->first()
            : null;
        if (! $business) {
            $errors[] = "UMKM induk '{$businessKey}' tidak ditemukan.";
        }

        $slug = $business ? Str::slug($business->id.'-'.$productName) : null;
        $uniqueKey = $slug ? 'prod:'.$slug : null;
        $exists = $slug ? BusinessProduct::withTrashed()->where('slug', $slug)->exists() : false;

        $normalized = [
            'business_id' => $business?->id,
            'product_name' => mb_substr($productName, 0, 180),
            'slug' => $slug,
            'description' => ($data['deskripsi'] ?? null) ? strip_tags(trim((string) $data['deskripsi'])) : null,
            'packaging_info' => ($data['kemasan'] ?? null) ? mb_substr(trim((string) $data['kemasan']), 0, 150) : null,
            'certification_note' => ($data['sertifikasi'] ?? null) ? mb_substr(trim((string) $data['sertifikasi']), 0, 150) : null,
            'price_label' => ($data['harga_label'] ?? null) ? mb_substr(trim((string) $data['harga_label']), 0, 80) : null,
            'price_updated_at' => ($data['harga_label'] ?? null) ? now()->toDateString() : null,
            'is_featured' => $this->parseBoolean($data['unggulan'] ?? 'tidak'),
        ];

        return [$errors, $normalized, $uniqueKey, $exists];
    }

    private function validateVillagePotential(array $data): array
    {
        $errors = [];
        $title = trim((string) ($data['nama'] ?? ''));
        $categoryName = trim((string) ($data['kategori'] ?? ''));
        $description = trim((string) ($data['deskripsi'] ?? ''));
        $sourceNote = trim((string) ($data['sumber'] ?? ''));

        if ($title === '') {
            $errors[] = 'Kolom nama potensi wajib diisi.';
        }
        if ($description === '') {
            $errors[] = 'Kolom deskripsi wajib diisi.';
        }
        if ($sourceNote === '') {
            $errors[] = 'Kolom sumber data wajib diisi.';
        }

        $category = $categoryName !== ''
            ? PotentialCategory::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($categoryName)])->first()
            : null;
        if (! $category) {
            $errors[] = "Kategori potensi '{$categoryName}' belum terdaftar.";
        }

        $slug = Str::slug($title);
        $uniqueKey = $slug !== '' ? 'pot:'.$slug : null;
        $exists = $slug !== '' ? VillagePotential::withTrashed()->where('slug', $slug)->exists() : false;

        $normalized = [
            'category_id' => $category?->id,
            'title' => mb_substr($title, 0, 200),
            'slug' => $slug,
            'description' => strip_tags($description),
            'location' => ($data['lokasi'] ?? null) ? mb_substr(trim((string) $data['lokasi']), 0, 200) : null,
            'source_note' => mb_substr($sourceNote, 0, 255),
            'is_featured' => $this->parseBoolean($data['unggulan'] ?? 'tidak'),
        ];

        return [$errors, $normalized, $uniqueKey, $exists];
    }

    private function parseNonNegativeInt(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        $clean = str_replace(['.', ',', ' '], '', trim((string) $value));
        if (! ctype_digit($clean)) {
            return null;
        }

        return (int) $clean;
    }

    private function parseOptionalNonNegativeInt(mixed $value, string $field, array &$errors): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        $parsed = $this->parseNonNegativeInt($value);
        if ($parsed === null) {
            $errors[] = "Kolom {$field} harus berupa angka non-negatif.";
        }

        return $parsed;
    }

    private function normalizeDemographicDimension(string $raw): string
    {
        $key = strtolower(trim(preg_replace('/\s+/u', ' ', $raw) ?? ''));

        return match ($key) {
            'age_group', 'usia', 'umur', 'kelompok usia', 'kelompok_usia', 'kelompok umur', 'kelompok_umur', 'age' => DemographicDimension::AgeGroup->value,
            'education', 'pendidikan', 'tingkat pendidikan', 'tingkat_pendidikan' => DemographicDimension::Education->value,
            'occupation', 'pekerjaan', 'mata pencaharian', 'mata_pencaharian', 'profesi', 'job' => DemographicDimension::Occupation->value,
            'region', 'wilayah', 'dusun', 'rw', 'rt', 'area', 'sebaran wilayah', 'sebaran_wilayah' => DemographicDimension::Region->value,
            default => $key,
        };
    }

    private function parseDate(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $trimmed = trim($value);

        // Tangani angka serial tanggal Excel (mis. 46203)
        if (is_numeric($trimmed) && (float) $trimmed > 20000 && (float) $trimmed < 100000) {
            try {
                return Date::excelToDateTimeObject((float) $trimmed)->format('Y-m-d');
            } catch (\Throwable) {
            }
        }

        foreach (['d/m/Y', 'd-m-Y', 'Y/m/d', 'Y-m-d'] as $format) {
            try {
                $dt = Carbon::createFromFormat($format, $trimmed);
                if ($dt !== false && $dt->format($format) === $trimmed) {
                    return $dt->toDateString();
                }
            } catch (\Throwable) {
            }
        }

        try {
            return Carbon::parse($trimmed)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseBoolean(?string $value): bool
    {
        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'ya', 'yes', 'y'], true);
    }
}
