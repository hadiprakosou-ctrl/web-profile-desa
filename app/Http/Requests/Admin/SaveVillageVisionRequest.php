<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SaveVillageVisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('village_profile.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'vision_text' => ['required', 'string', 'max:2000'],
            'period_start' => ['required', 'integer', 'min:1990', 'max:2100'],
            'period_end' => ['required', 'integer', 'gte:period_start', 'max:2100'],
            'source_note' => ['nullable', 'string', 'max:255'],
            'is_current' => ['nullable', 'boolean'],
            'status' => ['required', 'in:draft,published,archived'],
            'missions' => ['nullable', 'array'],
            'missions.*' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
