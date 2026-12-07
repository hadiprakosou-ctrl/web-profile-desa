<?php

namespace App\Services\Import;

use App\Enums\ContentStatus;
use App\Enums\ImportBatchStatus;
use App\Models\ImportBatch;
use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ImportRollbackService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function rollback(ImportBatch $batch): ImportBatch
    {
        if ($batch->status !== ImportBatchStatus::Committed) {
            throw new InvalidArgumentException('Hanya batch berstatus Committed yang dapat di-rollback.');
        }

        $changes = $batch->changes()->orderByDesc('id')->get();
        if ($changes->isEmpty()) {
            throw new InvalidArgumentException('Batch ini tidak memiliki catatan perubahan untuk di-rollback.');
        }

        DB::transaction(function () use ($batch, $changes): void {
            foreach ($changes as $change) {
                $modelClass = $change->entity_type;
                if (! class_exists($modelClass)) {
                    throw new InvalidArgumentException("Entitas {$modelClass} tidak valid untuk rollback.");
                }

                /** @var Model|null $record */
                $record = method_exists($modelClass, 'withTrashed')
                    ? $modelClass::withTrashed()->find($change->entity_id)
                    : $modelClass::query()->find($change->entity_id);

                if (! $record) {
                    continue;
                }

                // PRD 7.5a: Tolak rollback bila data hasil batch sudah berstatus published
                if ($record->getAttribute('status') === ContentStatus::Published) {
                    throw new InvalidArgumentException('Rollback ditolak: sebagian data hasil impor sudah berstatus Terbit (published). Tarik ke arsip terlebih dahulu.');
                }

                // PRD 7.5b: Tolak rollback bila baris sudah dimodifikasi setelah batch diterapkan
                $recordUpdatedAt = $record->getAttribute('updated_at');
                if ($recordUpdatedAt && $change->applied_at && $recordUpdatedAt->gt($change->applied_at->copy()->addSecond())) {
                    throw new InvalidArgumentException('Rollback ditolak: sebagian data telah diubah secara manual atau oleh batch lain setelah commit.');
                }

                if ($change->change_type === 'inserted') {
                    method_exists($record, 'forceDelete') ? $record->forceDelete() : $record->delete();
                } elseif ($change->change_type === 'updated' && is_array($change->before_snapshot_json)) {
                    $restorable = collect($change->before_snapshot_json)
                        ->except(['id', 'created_at', 'updated_at', 'deleted_at'])
                        ->all();
                    $record->forceFill($restorable)->save();
                }
            }

            $batch->update([
                'status' => ImportBatchStatus::RolledBack->value,
                'rolled_back_at' => now(),
            ]);
        });

        $this->audit->record(
            action: 'import_rollback',
            entityType: 'import_batches',
            entityId: $batch->id,
            summary: "Rollback terkendali pada batch impor #{$batch->id} ({$batch->dataset_key->value})",
        );

        return $batch->fresh();
    }
}
