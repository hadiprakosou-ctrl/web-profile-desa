<?php

namespace App\Http\Requests\Admin;

use App\Enums\AdministrativeUnitType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAdministrativeUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('regions.manage') ?? false;
    }

    public function rules(): array
    {
        $unitId = $this->route('unit')?->id;

        return [
            'parent_id' => ['nullable', 'exists:administrative_units,id'],
            'unit_type' => ['required', Rule::enum(AdministrativeUnitType::class)],
            'unit_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('administrative_units', 'unit_code')->ignore($unitId),
            ],
            'unit_name' => ['required', 'string', 'max:120'],
            'head_name' => ['nullable', 'string', 'max:150'],
            'head_name_public' => ['nullable', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
