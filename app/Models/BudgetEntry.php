<?php

namespace App\Models;

use App\Enums\BudgetSection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetEntry extends Model
{
    protected $fillable = [
        'budget_report_id',
        'section',
        'category_name',
        'budget_amount',
        'realized_amount',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'section' => BudgetSection::class,
            'budget_amount' => 'integer',
            'realized_amount' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(BudgetReport::class, 'budget_report_id');
    }

    public function realizationPercentage(): float
    {
        return BudgetReport::percentageOf($this->realized_amount, $this->budget_amount);
    }
}
