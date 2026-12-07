<?php

namespace App\Models;

use App\Enums\AdministrativeUnitType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdministrativeUnit extends Model
{
    protected $fillable = [
        'parent_id',
        'unit_type',
        'unit_code',
        'unit_name',
        'head_name',
        'head_name_public',
        'sort_order',
        'is_active',
        'import_batch_id',
    ];

    protected function casts(): array
    {
        return [
            'unit_type' => AdministrativeUnitType::class,
            'head_name_public' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }
}
