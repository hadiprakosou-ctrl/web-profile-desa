<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveOrganizationalPositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('officials.manage') ?? false;
    }

    public function rules(): array
    {
        $positionId = $this->route('position')?->id;

        return [
            'parent_position_id' => ['nullable', 'exists:organizational_positions,id'],
            'position_code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('organizational_positions', 'position_code')->ignore($positionId),
            ],
            'position_name' => ['required', 'string', 'max:150'],
            'unit_name' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
