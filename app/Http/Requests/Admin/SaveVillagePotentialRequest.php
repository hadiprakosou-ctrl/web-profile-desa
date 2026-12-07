<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveVillagePotentialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('potential.manage') ?? false;
    }

    public function rules(): array
    {
        $potentialId = $this->route('potential')?->id;

        return [
            'category_id' => ['required', 'exists:potential_categories,id'],
            'title' => ['required', 'string', 'max:200'],
            'slug' => [
                'nullable',
                'string',
                'max:220',
                'alpha_dash',
                Rule::unique('village_potentials', 'slug')->ignore($potentialId),
            ],
            'description' => ['required', 'string'],
            'location' => ['nullable', 'string', 'max:200'],
            'administrative_unit_id' => ['nullable', 'exists:administrative_units,id'],
            'source_note' => ['required', 'string', 'max:255'],
            'is_featured' => ['nullable', 'boolean'],
            'workflow_action' => ['required', 'in:draft,pending_review,publish,archived'],
            'cover' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }
}
