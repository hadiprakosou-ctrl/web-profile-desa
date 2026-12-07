<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SaveVillageGreetingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('greetings.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'village_official_id' => ['nullable', 'exists:village_officials,id'],
            'speaker_name' => ['required', 'string', 'max:150'],
            'speaker_title' => ['required', 'string', 'max:150'],
            'term_label' => ['nullable', 'string', 'max:80'],
            'headline' => ['required', 'string', 'max:200'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'photo_alt' => ['nullable', 'string', 'max:255'],
            'workflow_action' => ['required', 'in:draft,pending_review,publish,archived'],
        ];
    }

    public function messages(): array
    {
        return [
            'speaker_name.required' => 'Nama penyampai sambutan wajib diisi.',
            'speaker_title.required' => 'Jabatan penyampai sambutan wajib diisi.',
            'headline.required' => 'Judul sambutan wajib diisi.',
            'body.required' => 'Isi sambutan wajib diisi.',
            'photo.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
