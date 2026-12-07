<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Enums\VillageWorkStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class VillageWork extends Model
{
    protected $fillable = [
        'fiscal_year',
        'budget_report_id',
        'administrative_unit_id',
        'title',
        'slug',
        'sector',
        'location_note',
        'executor_name',
        'funding_source',
        'budget_amount',
        'realized_amount',
        'physical_progress_pct',
        'work_status',
        'start_date',
        'target_end_date',
        'completed_date',
        'description',
        'before_media_id',
        'after_media_id',
        'status',
        'rejection_note',
        'created_by',
        'reviewed_by',
        'reviewed_at',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'fiscal_year' => 'integer',
            'budget_amount' => 'integer',
            'realized_amount' => 'integer',
            'physical_progress_pct' => 'integer',
            'work_status' => VillageWorkStatus::class,
            'status' => ContentStatus::class,
            'start_date' => 'date',
            'target_end_date' => 'date',
            'completed_date' => 'date',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Published->value);
    }

    public function budgetReport(): BelongsTo
    {
        return $this->belongsTo(BudgetReport::class, 'budget_report_id');
    }

    public function administrativeUnit(): BelongsTo
    {
        return $this->belongsTo(AdministrativeUnit::class, 'administrative_unit_id');
    }

    public function beforeMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'before_media_id');
    }

    public function afterMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'after_media_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'reviewed_by');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(VillageWorkUpdate::class, 'village_work_id')
            ->orderByDesc('report_date')
            ->orderByDesc('id');
    }

    public function budgetRealizationPct(): float
    {
        return BudgetReport::percentageOf($this->realized_amount, $this->budget_amount);
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($title) ?: 'kegiatan-pembangunan', 180, '');
        $slug = $base;
        $counter = 2;

        while (self::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('slug', $slug)
            ->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
