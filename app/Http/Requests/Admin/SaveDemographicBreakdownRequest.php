<?php

namespace App\Http\Requests\Admin;

use App\Enums\DemographicDimension;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDemographicBreakdownRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->hasAnyPermission(['statistics.create', 'statistics.update', 'statistics.publish']) ?? false;
    }

    public function rules(): array
    {
        return [
            'dimension' => ['required', Rule::enum(DemographicDimension::class)],
            'category_name' => ['required', 'string', 'max:120'],
            'administrative_unit_id' => ['nullable', 'exists:administrative_units,id'],
            'population_count' => ['required', 'integer', 'min:0'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ];
    }
}
