<?php

namespace App\Http\Requests\Admin;

use App\Models\SiteSetting;
use Illuminate\Foundation\Http\FormRequest;

class ContactMessageRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! SiteSetting::isEnabled('module_contact_form_enabled', false)) {
            abort(404);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sender_name' => ['required', 'string', 'max:100'],
            'sender_contact' => ['required', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:1000'],
            'privacy_consent' => ['accepted'],
            'cf-turnstile-response' => ['required', 'string', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'sender_name.required' => 'Nama pengirim wajib diisi.',
            'sender_name.max' => 'Nama pengirim maksimal 100 karakter.',
            'sender_contact.required' => 'Nomor telepon atau email wajib diisi.',
            'subject.required' => 'Subjek pesan wajib diisi.',
            'message.required' => 'Isi pesan wajib diisi.',
            'message.max' => 'Isi pesan maksimal 1000 karakter.',
            'privacy_consent.accepted' => 'Anda harus menyetujui kebijakan privasi.',
            'cf-turnstile-response.required' => 'Silakan selesaikan pemeriksaan keamanan sebelum mengirim pesan.',
        ];
    }
}
