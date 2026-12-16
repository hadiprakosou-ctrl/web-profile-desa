<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateSiteSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('settings.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'module_contact_form_enabled' => ['nullable', 'boolean'],
            'module_map_enabled' => ['nullable', 'boolean'],
            'module_search_enabled' => ['nullable', 'boolean'],
            'module_development_enabled' => ['nullable', 'boolean'],
            'module_apbdes_enabled' => ['nullable', 'boolean'],
            'module_service_guide_enabled' => ['nullable', 'boolean'],
            'module_letter_submission_enabled' => ['nullable', 'boolean'],
            'module_complaints_enabled' => ['nullable', 'boolean'],
            'footer_copyright_year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'village_boundary_geojson' => ['nullable', 'string', 'max:200000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->boolean('module_contact_form_enabled') && ! config('services.turnstile.configured')) {
                $validator->errors()->add('module_contact_form_enabled', 'Form kontak belum dapat diaktifkan sebelum TURNSTILE_SITE_KEY dan TURNSTILE_SECRET_KEY dikonfigurasi.');
            }

            $rawGeoJson = trim((string) $this->input('village_boundary_geojson', ''));
            if ($rawGeoJson !== '') {
                $decoded = json_decode($rawGeoJson, true);
                $allowedTypes = ['FeatureCollection', 'Feature', 'Polygon', 'MultiPolygon'];
                if (! is_array($decoded) || ! in_array($decoded['type'] ?? '', $allowedTypes, true)) {
                    $validator->errors()->add('village_boundary_geojson', 'Format GeoJSON batas wilayah tidak valid. Gunakan JSON bertipe FeatureCollection, Feature, Polygon, atau MultiPolygon.');
                }
            }
        });
    }
}
