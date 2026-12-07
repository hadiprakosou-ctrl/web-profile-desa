<?php

namespace App\Models;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VillageVision extends Model
{
    protected $fillable = [
        'vision_text',
        'period_start',
        'period_end',
        'source_note',
        'is_current',
        'status',
        'created_by',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'integer',
            'period_end' => 'integer',
            'is_current' => 'boolean',
            'status' => ContentStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function missions(): HasMany
    {
        return $this->hasMany(VillageMission::class, 'vision_id')->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'created_by');
    }
}
