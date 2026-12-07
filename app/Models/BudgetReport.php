<?php

namespace App\Models;

use App\Enums\BudgetSection;
use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class BudgetReport extends Model
{
    protected $fillable = [
        'fiscal_year',
        'title',
        'source_note',
        'realization_cutoff_date',
        'notes',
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
            'realization_cutoff_date' => 'date',
            'status' => ContentStatus::class,
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(BudgetEntry::class)
            ->orderBy('section')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'reviewed_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Published->value);
    }

    public function entriesFor(BudgetSection $section): Collection
    {
        return $this->entries
            ->filter(fn (BudgetEntry $entry): bool => $entry->section === $section)
            ->sortBy('sort_order')
            ->values();
    }

    public function totalBudget(BudgetSection $section): int
    {
        return (int) $this->entriesFor($section)->sum('budget_amount');
    }

    public function totalRealized(BudgetSection $section): int
    {
        return (int) $this->entriesFor($section)->sum('realized_amount');
    }

    public function surplusDeficitBudget(): int
    {
        return $this->totalBudget(BudgetSection::Revenue) - $this->totalBudget(BudgetSection::Expenditure);
    }

    public function surplusDeficitRealized(): int
    {
        return $this->totalRealized(BudgetSection::Revenue) - $this->totalRealized(BudgetSection::Expenditure);
    }

    public static function percentageOf(int $part, int $whole): float
    {
        if ($whole <= 0) {
            return 0.0;
        }

        return round(($part / $whole) * 100, 1);
    }

    public static function formatCompactIdr(int $amount): string
    {
        $abs = abs($amount);
        if ($abs >= 1_000_000_000) {
            $formatted = number_format($abs / 1_000_000_000, 2, ',', '.').' M';
        } elseif ($abs >= 1_000_000) {
            $formatted = number_format($abs / 1_000_000, 1, ',', '.').' Jt';
            $formatted = str_replace(',0 Jt', ' Jt', $formatted);
        } elseif ($abs >= 1_000) {
            $formatted = number_format($abs / 1_000, 0, ',', '.').' Rb';
        } else {
            $formatted = number_format($abs, 0, ',', '.');
        }

        return $amount < 0 ? "(Rp {$formatted})" : "Rp {$formatted}";
    }

    public static function formatFullIdr(int $amount): string
    {
        $formatted = number_format(abs($amount), 0, ',', '.');

        return $amount < 0 ? "(Rp {$formatted})" : "Rp {$formatted}";
    }
}
