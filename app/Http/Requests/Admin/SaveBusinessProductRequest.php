<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SaveBusinessProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->hasAnyPermission(['umkm.manage', 'umkm.publish']) ?? false;
    }

    public function rules(): array
    {
        return [
            'business_id' => ['required', 'exists:business_profiles,id'],
            'product_name' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'packaging_info' => ['nullable', 'string', 'max:150'],
            'certification_note' => ['nullable', 'string', 'max:150'],
            'price_label' => ['nullable', 'string', 'max:80'],
            'price_updated_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
            'status' => ['required', 'in:draft,pending_review,published,archived'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }
}
