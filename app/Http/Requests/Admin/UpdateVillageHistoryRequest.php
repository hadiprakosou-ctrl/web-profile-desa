<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateVillageHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('village_profile.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'content' => ['required', 'string'],
            'source_note' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:draft,published'],
            'cover_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'cover_caption' => ['nullable', 'string', 'max:255'],
        ];
    }
}
