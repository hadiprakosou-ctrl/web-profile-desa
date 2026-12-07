<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SaveVillageOfficialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('officials.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'position_id' => ['required', 'exists:organizational_positions,id'],
            'name' => ['required', 'string', 'max:150'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'term_start' => ['nullable', 'date'],
            'term_end' => ['nullable', 'date', 'after_or_equal:term_start'],
            'display_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
            'status' => ['required', 'in:draft,published,archived'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
