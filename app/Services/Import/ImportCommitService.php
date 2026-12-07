<?php

namespace App\Services\Import;

use App\Enums\ContentStatus;
use App\Enums\ImportBatchStatus;
use App\Enums\ImportDatasetKey;
use App\Models\AdministrativeUnit;
use App\Models\BusinessProduct;
use App\Models\BusinessProfile;
use App\Models\DemographicBreakdown;
use App\Models\DemographicSnapshot;
use App\Models\ImportBatch;
use App\Models\ImportBatchChange;
use App\Models\VillageOfficial;
use App\Models\VillagePotential;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ImportCommitService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function commit(ImportBatch $batch, int $committedById): ImportBatch
    {
        if ($batch->status !== ImportBatchStatus::Preview) {
            throw new InvalidArgumentException('Batch impor hanya dapat di-commit setelah melewati tahap preview.');
        }

        if ($batch->invalid_rows > 0) {
            throw new InvalidArgumentException('Batch masih memiliki baris invalid. Perbaiki file atau batalkan batch sebelum commit.');
        }

        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $now = now();

        DB::transaction(function () use ($batch, $committedById, &$inserted, &$updated, &$skipped, $now): void {
            $dataset = $batch->dataset_key;

            $batch->stagingRows()->chunkById(200, function ($rows) use ($batch, $dataset, $committedById, &$inserted, &$updated, &$skipped, $now): void {
                foreach ($rows as $row) {
                    if ($row->row_action === 'skip') {
                        $skipped++;

                        continue;
                    }

                    $data = $row->normalized_data_json ?? [];
                    [$entityType, $entityId, $changeType, $beforeSnapshot] = $this->applyRow($dataset, $data, $row->row_action, $batch->id, $committedById);

                    ImportBatchChange::query()->create([
                        'batch_id' => $batch->id,
                        'entity_type' => $entityType,
                        'entity_id' => $entityId,
                        'change_type' => $changeType,
                        'before_snapshot_json' => $beforeSnapshot,
                        'applied_at' => $now,
                    ]);

                    if ($changeType === 'inserted') {
                        $inserted++;
                    } else {
                        $updated++;
                    }
                }
            });

            $batch->update([
                'status' => ImportBatchStatus::Committed->value,
                'committed_by' => $committedById,
                'committed_at' => $now,
                'inserted_rows' => $inserted,
                'updated_rows' => $updated,
                'skipped_rows' => $skipped,
            ]);
        });

        $this->audit->record(
            action: 'import_commit',
            entityType: 'import_batches',
            entityId: $batch->id,
            summary: "Commit impor {$batch->dataset_key->value}: {$inserted} ditambah, {$updated} diperbarui, {$skipped} dilewati",
            newValues: [
                'dataset' => $batch->dataset_key->value,
                'inserted' => $inserted,
                'updated' => $updated,
                'skipped' => $skipped,
            ],
        );

        return $batch->fresh();
    }

    /**
     * @return array{0: string, 1: int, 2: string, 3: ?array}
     */
    private function applyRow(ImportDatasetKey $dataset, array $data, string $rowAction, int $batchId, int $actorId): array
    {
        return match ($dataset) {
            ImportDatasetKey::DemographicSnapshots => $this->commitDemographicSnapshot($data, $batchId, $actorId),
            ImportDatasetKey::DemographicBreakdowns => $this->commitDemographicBreakdown($data, $rowAction, $batchId),
            ImportDatasetKey::AdministrativeUnits => $this->commitAdministrativeUnit($data, $rowAction, $batchId),
            ImportDatasetKey::VillageOfficials => $this->commitVillageOfficial($data, $rowAction, $batchId),
            ImportDatasetKey::BusinessProfiles => $this->commitBusinessProfile($data, $rowAction, $batchId),
            ImportDatasetKey::BusinessProducts => $this->commitBusinessProduct($data, $rowAction, $batchId),
            ImportDatasetKey::VillagePotentials => $this->commitVillagePotential($data, $rowAction, $batchId),
        };
    }

    private function commitDemographicSnapshot(array $data, int $batchId, int $actorId): array
    {
        // PRD 10.2: hasil impor statistik masuk status pending_review (tidak langsung published)
        $snapshot = DemographicSnapshot::query()->create([
            'period_year' => $data['period_year'],
            'period_key' => $data['period_key'],
            'period_date' => $data['period_date'],
            'population_total' => $data['population_total'],
            'male_total' => $data['male_total'],
            'female_total' => $data['female_total'],
            'household_total' => $data['household_total'],
            'source_note' => $data['source_note'],
            'indicator_notes' => $data['indicator_notes'],
            'status' => ContentStatus::PendingReview->value,
            'created_by' => $actorId,
            'import_batch_id' => $batchId,
        ]);

        return [DemographicSnapshot::class, $snapshot->id, 'inserted', null];
    }

    private function commitDemographicBreakdown(array $data, string $rowAction, int $batchId): array
    {
        $existing = DemographicBreakdown::query()
            ->where('snapshot_id', $data['snapshot_id'])
            ->where('dimension', $data['dimension'])
            ->where('category_name', $data['category_name'])
            ->first();

        if ($existing && $rowAction === 'update') {
            $before = $existing->toArray();
            $existing->update([
                'administrative_unit_id' => $data['administrative_unit_id'],
                'population_count' => $data['population_count'],
                'sort_order' => $data['sort_order'],
                'import_batch_id' => $batchId,
            ]);

            return [DemographicBreakdown::class, $existing->id, 'updated', $before];
        }

        $record = DemographicBreakdown::query()->create([
            'snapshot_id' => $data['snapshot_id'],
            'dimension' => $data['dimension'],
            'category_name' => $data['category_name'],
            'administrative_unit_id' => $data['administrative_unit_id'],
            'population_count' => $data['population_count'],
            'sort_order' => $data['sort_order'],
            'import_batch_id' => $batchId,
        ]);

        return [DemographicBreakdown::class, $record->id, 'inserted', null];
    }

    private function commitAdministrativeUnit(array $data, string $rowAction, int $batchId): array
    {
        $existing = AdministrativeUnit::query()->where('unit_code', $data['unit_code'])->first();
        $parentId = $data['parent_id'] ?? null;
        if ($parentId === null && ! empty($data['parent_code'])) {
            $parentId = AdministrativeUnit::query()->where('unit_code', $data['parent_code'])->value('id');
        }

        if ($existing && $rowAction === 'update') {
            $before = $existing->toArray();
            $existing->update([
                'parent_id' => $parentId,
                'unit_type' => $data['unit_type'],
                'unit_name' => $data['unit_name'],
                'head_name' => $data['head_name'],
                'head_name_public' => $data['head_name_public'],
                'sort_order' => $data['sort_order'],
                'import_batch_id' => $batchId,
            ]);

            return [AdministrativeUnit::class, $existing->id, 'updated', $before];
        }

        $unit = AdministrativeUnit::query()->create([
            'parent_id' => $parentId,
            'unit_type' => $data['unit_type'],
            'unit_code' => $data['unit_code'],
            'unit_name' => $data['unit_name'],
            'head_name' => $data['head_name'],
            'head_name_public' => $data['head_name_public'],
            'sort_order' => $data['sort_order'],
            'is_active' => true,
            'import_batch_id' => $batchId,
        ]);

        return [AdministrativeUnit::class, $unit->id, 'inserted', null];
    }

    private function commitVillageOfficial(array $data, string $rowAction, int $batchId): array
    {
        $existing = VillageOfficial::query()
            ->where('position_id', $data['position_id'])
            ->where('name', $data['name'])
            ->first();

        if ($existing && $rowAction === 'update') {
            $before = $existing->toArray();
            $existing->update([
                'term_start' => $data['term_start'],
                'term_end' => $data['term_end'],
                'display_order' => $data['display_order'],
                'import_batch_id' => $batchId,
            ]);

            return [VillageOfficial::class, $existing->id, 'updated', $before];
        }

        $official = VillageOfficial::query()->create([
            'position_id' => $data['position_id'],
            'name' => $data['name'],
            'term_start' => $data['term_start'],
            'term_end' => $data['term_end'],
            'display_order' => $data['display_order'],
            'is_active' => true,
            'status' => ContentStatus::PendingReview->value,
            'import_batch_id' => $batchId,
        ]);

        return [VillageOfficial::class, $official->id, 'inserted', null];
    }

    private function commitBusinessProfile(array $data, string $rowAction, int $batchId): array
    {
        $existing = $data['business_code']
            ? BusinessProfile::withTrashed()->where('business_code', $data['business_code'])->first()
            : BusinessProfile::withTrashed()->where('slug', $data['slug'])->first();

        if ($existing && $rowAction === 'update') {
            $before = $existing->toArray();
            $existing->update([
                'category_id' => $data['category_id'],
                'business_name' => $data['business_name'],
                'description' => $data['description'],
                'owner_display_name' => $data['owner_display_name'],
                'administrative_unit_id' => $data['administrative_unit_id'],
                'public_phone' => $data['public_phone'],
                'public_contact_consent' => $data['public_contact_consent'],
                'consent_note' => $data['consent_note'],
                'import_batch_id' => $batchId,
            ]);

            return [BusinessProfile::class, $existing->id, 'updated', $before];
        }

        $profile = BusinessProfile::query()->create([
            'category_id' => $data['category_id'],
            'business_code' => $data['business_code'],
            'business_name' => $data['business_name'],
            'slug' => BusinessProfile::generateUniqueSlug($data['business_name']),
            'description' => $data['description'],
            'owner_display_name' => $data['owner_display_name'],
            'administrative_unit_id' => $data['administrative_unit_id'],
            'public_phone' => $data['public_phone'],
            'public_contact_consent' => $data['public_contact_consent'],
            'consent_note' => $data['consent_note'],
            'is_active' => true,
            'status' => ContentStatus::PendingReview->value,
            'import_batch_id' => $batchId,
        ]);

        return [BusinessProfile::class, $profile->id, 'inserted', null];
    }

    private function commitBusinessProduct(array $data, string $rowAction, int $batchId): array
    {
        $existing = BusinessProduct::withTrashed()->where('slug', $data['slug'])->first();

        if ($existing && $rowAction === 'update') {
            $before = $existing->toArray();
            $existing->update([
                'description' => $data['description'],
                'packaging_info' => $data['packaging_info'],
                'certification_note' => $data['certification_note'],
                'price_label' => $data['price_label'],
                'price_updated_at' => $data['price_updated_at'],
                'is_featured' => $data['is_featured'],
                'import_batch_id' => $batchId,
            ]);

            return [BusinessProduct::class, $existing->id, 'updated', $before];
        }

        $product = BusinessProduct::query()->create([
            'business_id' => $data['business_id'],
            'product_name' => $data['product_name'],
            'slug' => BusinessProduct::generateUniqueSlug($data['business_id'].'-'.$data['product_name']),
            'description' => $data['description'],
            'packaging_info' => $data['packaging_info'],
            'certification_note' => $data['certification_note'],
            'price_label' => $data['price_label'],
            'price_updated_at' => $data['price_updated_at'],
            'is_featured' => $data['is_featured'],
            'status' => ContentStatus::PendingReview->value,
            'import_batch_id' => $batchId,
        ]);

        return [BusinessProduct::class, $product->id, 'inserted', null];
    }

    private function commitVillagePotential(array $data, string $rowAction, int $batchId): array
    {
        $existing = VillagePotential::withTrashed()->where('slug', $data['slug'])->first();

        if ($existing && $rowAction === 'update') {
            $before = $existing->toArray();
            $existing->update([
                'category_id' => $data['category_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'location' => $data['location'],
                'source_note' => $data['source_note'],
                'is_featured' => $data['is_featured'],
                'import_batch_id' => $batchId,
            ]);

            return [VillagePotential::class, $existing->id, 'updated', $before];
        }

        $potential = VillagePotential::query()->create([
            'category_id' => $data['category_id'],
            'title' => $data['title'],
            'slug' => VillagePotential::generateUniqueSlug($data['title']),
            'description' => $data['description'],
            'location' => $data['location'],
            'source_note' => $data['source_note'],
            'is_featured' => $data['is_featured'],
            'status' => ContentStatus::PendingReview->value,
            'import_batch_id' => $batchId,
        ]);

        return [VillagePotential::class, $potential->id, 'inserted', null];
    }
}
