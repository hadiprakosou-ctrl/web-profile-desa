<?php

namespace App\Models;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VillageMission extends Model
{
    protected $fillable = [
        'vision_id',
        'mission_text',
        'sort_order',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'status' => ContentStatus::class,
        ];
    }

    public function vision(): BelongsTo
    {
        return $this->belongsTo(VillageVision::class, 'vision_id');
    }
}
