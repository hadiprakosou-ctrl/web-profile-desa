<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VillageWorkUpdate extends Model
{
    protected $fillable = [
        'village_work_id',
        'report_date',
        'progress_pct',
        'spent_amount',
        'summary',
        'photo_media_id',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'progress_pct' => 'integer',
            'spent_amount' => 'integer',
        ];
    }

    public function work(): BelongsTo
    {
        return $this->belongsTo(VillageWork::class, 'village_work_id');
    }

    public function photoMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'photo_media_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'recorded_by');
    }
}
