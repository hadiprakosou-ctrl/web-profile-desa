<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateVillageProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('village_profile.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'village_name' => ['required', 'string', 'max:120'],
            'official_name' => ['required', 'string', 'max:180'],
            'subdistrict_name' => ['required', 'string', 'max:120'],
            'regency_name' => ['required', 'string', 'max:120'],
            'province_name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email:rfc', 'max:190'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'area_km2' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'operational_hours_text' => ['nullable', 'string', 'max:1000'],
            'social_instagram' => ['nullable', 'url:http,https', 'max:255'],
            'social_facebook' => ['nullable', 'url:http,https', 'max:255'],
            'social_youtube' => ['nullable', 'url:http,https', 'max:255'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hero_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'hero_caption' => ['nullable', 'string', 'max:255'],
            'module_contact_form_enabled' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->boolean('module_contact_form_enabled') && ! config('services.turnstile.configured')) {
                $validator->errors()->add('module_contact_form_enabled', 'Form kontak belum dapat diaktifkan sebelum TURNSTILE_SITE_KEY dan TURNSTILE_SECRET_KEY dikonfigurasi.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'village_name.required' => 'Nama desa wajib diisi.',
            'official_name.required' => 'Nama resmi pemerintah desa wajib diisi.',
            'email.email' => 'Format alamat email resmi tidak valid.',
            'logo.mimes' => 'Logo harus berformat JPG, PNG, atau WebP.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
            'logo.uploaded' => 'Logo gagal diunggah oleh server (pastikan ukuran file tidak melebihi batas unggah PHP 2 MB).',
            'hero_image.mimes' => 'Foto lanskap hero harus berformat JPG, PNG, atau WebP.',
            'hero_image.max' => 'Ukuran foto lanskap hero maksimal 4 MB.',
            'hero_image.uploaded' => 'Foto lanskap hero gagal diunggah oleh server (pastikan ukuran file tidak melebihi batas unggah PHP saat ini).',
        ];
    }
}
