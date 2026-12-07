<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportBatchChange extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'batch_id',
        'entity_type',
        'entity_id',
        'change_type',
        'before_snapshot_json',
        'applied_at',
    ];

    protected function casts(): array
    {
        return [
            'entity_id' => 'integer',
            'before_snapshot_json' => 'array',
            'applied_at' => 'datetime',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'batch_id');
    }
}
