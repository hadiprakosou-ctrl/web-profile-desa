<?php

namespace App\Models;

use App\Enums\ComplaintStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VillageComplaintLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'village_complaint_id',
        'from_status',
        'to_status',
        'public_note',
        'internal_note',
        'actor_type',
        'acted_by',
        'actor_name',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => ComplaintStatus::class,
            'to_status' => ComplaintStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(VillageComplaint::class, 'village_complaint_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'acted_by');
    }
}
