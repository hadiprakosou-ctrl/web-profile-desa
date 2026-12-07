<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SaveGalleryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('gallery.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'alt_text' => ['required', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:255'],
            'photographer_credit' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ];
    }

    public function messages(): array
    {
        return [
            'alt_text.required' => 'Teks alternatif (alt text) foto wajib diisi demi aksesibilitas WCAG 2.1 AA.',
        ];
    }
}
