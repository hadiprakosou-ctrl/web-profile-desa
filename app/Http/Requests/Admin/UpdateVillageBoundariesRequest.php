<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateVillageBoundariesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('regions.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'boundaries' => ['required', 'array'],
            'boundaries.*.neighbor_name' => ['nullable', 'string', 'max:150'],
            'boundaries.*.neighbor_subdistrict' => ['nullable', 'string', 'max:150'],
            'boundaries.*.source_note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
