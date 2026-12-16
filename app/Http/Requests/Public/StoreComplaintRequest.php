<?php

namespace App\Http\Requests\Public;

use App\Enums\ComplaintCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxKb = max(512, min(5120, (int) config('desa.complaints.max_attachment_kb', 4096)));

        return [
            'category' => ['required', Rule::in(array_column(ComplaintCategory::cases(), 'value'))],
            'title' => ['required', 'string', 'min:5', 'max:180'],
            'description' => ['required', 'string', 'min:15', 'max:3000'],
            'location_note' => ['nullable', 'string', 'max:255'],
            'administrative_unit_id' => ['nullable', 'integer', Rule::exists('administrative_units', 'id')->where('is_active', true)],
            'reporter_name' => ['required', 'string', 'min:3', 'max:120'],
            'reporter_whatsapp' => ['required', 'string', 'regex:/^(08|628|\+628)[0-9]{7,13}$/'],
            'reporter_email' => ['nullable', 'email:rfc', 'max:150'],
            'is_anonymous' => ['nullable', 'boolean'],
            'privacy_consent' => ['accepted'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', "max:{$maxKb}"],
        ];
    }

    public function attributes(): array
    {
        return [
            'category' => 'kategori pengaduan',
            'title' => 'judul pengaduan',
            'description' => 'uraian pengaduan',
            'location_note' => 'lokasi kejadian',
            'administrative_unit_id' => 'wilayah dusun/RW/RT',
            'reporter_name' => 'nama pelapor',
            'reporter_whatsapp' => 'nomor WhatsApp pelapor',
            'reporter_email' => 'alamat email',
            'privacy_consent' => 'persetujuan kebijakan privasi',
            'attachment' => 'lampiran foto/dokumen',
        ];
    }
}
