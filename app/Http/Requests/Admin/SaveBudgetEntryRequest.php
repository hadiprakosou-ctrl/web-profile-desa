<?php

namespace App\Http\Requests\Admin;

use App\Enums\BudgetSection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBudgetEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->hasAnyPermission(['budgets.create', 'budgets.update', 'budgets.publish']) ?? false;
    }

    public function rules(): array
    {
        return [
            'section' => ['required', Rule::enum(BudgetSection::class)],
            'category_name' => ['required', 'string', 'max:150'],
            'budget_amount' => ['required', 'integer', 'min:0'],
            'realized_amount' => ['required', 'integer', 'min:0'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ];
    }
}
