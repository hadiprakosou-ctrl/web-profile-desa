<?php

namespace App\Models;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VillageHistory extends Model
{
    protected $table = 'village_history';

    protected $fillable = [
        'title',
        'content',
        'cover_media_id',
        'source_note',
        'status',
        'updated_by',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function coverMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'cover_media_id');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(HistoryMilestone::class, 'village_history_id')->orderBy('sort_order');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'updated_by');
    }
}
