<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SaveVillageWorkUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->hasAnyPermission(['works.create', 'works.update', 'works.publish']) ?? false;
    }

    public function rules(): array
    {
        return [
            'report_date' => ['required', 'date'],
            'progress_pct' => ['required', 'integer', 'min:0', 'max:100'],
            'spent_amount' => ['required', 'integer', 'min:0'],
            'summary' => ['required', 'string', 'max:255'],
            'photo_media' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ];
    }
}
