<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportStagingRow extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'batch_id',
        'row_number',
        'raw_data_json',
        'normalized_data_json',
        'validation_errors_json',
        'row_action',
        'row_status',
    ];

    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
            'raw_data_json' => 'array',
            'normalized_data_json' => 'array',
            'validation_errors_json' => 'array',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'batch_id');
    }
}
