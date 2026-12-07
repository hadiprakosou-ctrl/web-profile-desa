<?php

namespace App\Models;

use App\Enums\BoundaryDirection;
use Illuminate\Database\Eloquent\Model;

class VillageBoundary extends Model
{
    public const CREATED_AT = null;

    protected $fillable = [
        'direction',
        'neighbor_name',
        'neighbor_subdistrict',
        'source_note',
    ];

    protected function casts(): array
    {
        return [
            'direction' => BoundaryDirection::class,
            'updated_at' => 'datetime',
        ];
    }
}
