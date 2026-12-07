<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrganizationalPosition extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'parent_position_id',
        'position_code',
        'position_name',
        'unit_name',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_position_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_position_id')->orderBy('sort_order');
    }

    public function officials(): HasMany
    {
        return $this->hasMany(VillageOfficial::class, 'position_id')->orderBy('display_order');
    }
}
