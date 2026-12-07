<?php

namespace App\Models;

use App\Enums\DemographicDimension;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DemographicBreakdown extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'snapshot_id',
        'dimension',
        'category_name',
        'administrative_unit_id',
        'population_count',
        'sort_order',
        'import_batch_id',
    ];

    protected function casts(): array
    {
        return [
            'dimension' => DemographicDimension::class,
            'population_count' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(DemographicSnapshot::class, 'snapshot_id');
    }

    public function administrativeUnit(): BelongsTo
    {
        return $this->belongsTo(AdministrativeUnit::class, 'administrative_unit_id');
    }
}
