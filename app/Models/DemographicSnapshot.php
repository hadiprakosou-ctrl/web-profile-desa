<?php

namespace App\Models;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DemographicSnapshot extends Model
{
    protected $fillable = [
        'period_year',
        'period_key',
        'period_date',
        'population_total',
        'male_total',
        'female_total',
        'household_total',
        'source_document_id',
        'source_note',
        'indicator_notes',
        'status',
        'created_by',
        'reviewed_by',
        'reviewed_at',
        'rejection_note',
        'published_at',
        'import_batch_id',
    ];

    protected function casts(): array
    {
        return [
            'period_year' => 'integer',
            'period_date' => 'date',
            'population_total' => 'integer',
            'male_total' => 'integer',
            'female_total' => 'integer',
            'household_total' => 'integer',
            'status' => ContentStatus::class,
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Published->value);
    }

    public function breakdowns(): HasMany
    {
        return $this->hasMany(DemographicBreakdown::class, 'snapshot_id')->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'reviewed_by');
    }

    public function periodLabel(): string
    {
        $formattedKey = str($this->period_key)->replace('_', ' ')->title()->toString();

        return "{$formattedKey} {$this->period_year}";
    }

    public function malePercentage(): ?float
    {
        if (! $this->population_total || $this->male_total === null) {
            return null;
        }

        return round(($this->male_total / $this->population_total) * 100, 1);
    }

    public function femalePercentage(): ?float
    {
        if (! $this->population_total || $this->female_total === null) {
            return null;
        }

        return round(($this->female_total / $this->population_total) * 100, 1);
    }
}
