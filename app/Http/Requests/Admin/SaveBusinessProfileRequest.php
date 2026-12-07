<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBusinessProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->hasAnyPermission(['umkm.manage', 'umkm.publish']) ?? false;
    }

    public function rules(): array
    {
        $umkmId = $this->route('umkm')?->id;

        return [
            'category_id' => ['required', 'exists:business_categories,id'],
            'business_code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('business_profiles', 'business_code')->ignore($umkmId),
            ],
            'business_name' => ['required', 'string', 'max:180'],
            'slug' => [
                'nullable',
                'string',
                'max:200',
                'alpha_dash',
                Rule::unique('business_profiles', 'slug')->ignore($umkmId),
            ],
            'description' => ['nullable', 'string', 'max:3000'],
            'owner_display_name' => ['required', 'string', 'max:120'],
            'administrative_unit_id' => ['required', 'exists:administrative_units,id'],
            'public_phone' => ['nullable', 'string', 'max:40'],
            'public_contact_consent' => ['nullable', 'boolean'],
            'consent_note' => ['required_if:public_contact_consent,1', 'nullable', 'string', 'max:255'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'workflow_action' => ['required', 'in:draft,pending_review,publish,archived'],
            'cover' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'consent_note.required_if' => 'Catatan/bukti persetujuan kontak publik wajib diisi jika izin publikasi kontak dicentang.',
        ];
    }
}
