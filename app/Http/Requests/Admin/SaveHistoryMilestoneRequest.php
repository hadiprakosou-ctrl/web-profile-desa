<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SaveHistoryMilestoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('village_profile.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'year_label' => ['required', 'string', 'max:30'],
            'event_title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'status' => ['required', 'in:draft,published'],
        ];
    }
}
