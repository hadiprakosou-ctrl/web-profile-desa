<?php

namespace App\Models;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoryMilestone extends Model
{
    protected $fillable = [
        'village_history_id',
        'year_label',
        'event_title',
        'description',
        'media_asset_id',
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

    public function history(): BelongsTo
    {
        return $this->belongsTo(VillageHistory::class, 'village_history_id');
    }

    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }
}
