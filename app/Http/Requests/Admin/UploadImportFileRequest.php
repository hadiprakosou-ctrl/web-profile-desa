<?php

namespace App\Http\Requests\Admin;

use App\Enums\ImportDatasetKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadImportFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('imports.create') ?? false;
    }

    public function rules(): array
    {
        $maxKb = (int) config('desa.import.max_file_kb', 2048);

        return [
            'dataset_key' => ['required', Rule::enum(ImportDatasetKey::class)],
            'duplicate_policy' => ['required', 'in:skip,update'],
            'file' => ['required', 'file', "max:{$maxKb}"],
        ];
    }

    public function messages(): array
    {
        return [
            'dataset_key.required' => 'Pilih jenis dataset Phase 1 terlebih dahulu.',
            'file.required' => 'Pilih file Excel (.xlsx) atau CSV (UTF-8) untuk diunggah.',
        ];
    }
}
