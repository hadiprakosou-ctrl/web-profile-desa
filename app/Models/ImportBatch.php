<?php

namespace App\Models;

use App\Enums\ImportBatchStatus;
use App\Enums\ImportDatasetKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    protected $fillable = [
        'dataset_key',
        'source_filename',
        'source_storage_path',
        'uploaded_by',
        'committed_by',
        'status',
        'duplicate_policy',
        'mapping_json',
        'total_rows',
        'valid_rows',
        'invalid_rows',
        'inserted_rows',
        'updated_rows',
        'skipped_rows',
        'committed_at',
        'rolled_back_at',
    ];

    protected function casts(): array
    {
        return [
            'dataset_key' => ImportDatasetKey::class,
            'status' => ImportBatchStatus::class,
            'mapping_json' => 'array',
            'total_rows' => 'integer',
            'valid_rows' => 'integer',
            'invalid_rows' => 'integer',
            'inserted_rows' => 'integer',
            'updated_rows' => 'integer',
            'skipped_rows' => 'integer',
            'committed_at' => 'datetime',
            'rolled_back_at' => 'datetime',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'uploaded_by');
    }

    public function committer(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'committed_by');
    }

    public function stagingRows(): HasMany
    {
        return $this->hasMany(ImportStagingRow::class, 'batch_id')->orderBy('row_number');
    }

    public function changes(): HasMany
    {
        return $this->hasMany(ImportBatchChange::class, 'batch_id');
    }
}
