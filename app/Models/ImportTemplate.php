<?php

namespace App\Models;

use App\Enums\ImportDatasetKey;
use Illuminate\Database\Eloquent\Model;

class ImportTemplate extends Model
{
    public const CREATED_AT = null;

    protected $fillable = [
        'dataset_key',
        'template_version',
        'schema_json',
        'mapping_preset_json',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'dataset_key' => ImportDatasetKey::class,
            'schema_json' => 'array',
            'mapping_preset_json' => 'array',
            'is_active' => 'boolean',
            'updated_at' => 'datetime',
        ];
    }
}
