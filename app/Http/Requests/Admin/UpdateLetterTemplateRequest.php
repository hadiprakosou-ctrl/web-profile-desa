<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLetterTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('letters.templates') ?? false;
    }

    public function rules(): array
    {
        return [
            'is_active' => ['nullable', 'boolean'],
            'supports_digital_signature' => ['nullable', 'boolean'],
            'legal_notice' => ['nullable', 'string', 'max:500'],
            'numbering_format' => ['required', 'string', 'max:120'],
            'subject_line' => ['required', 'string', 'max:200'],
            'body_html' => ['required', 'string', 'max:25000'],
            'closing_note' => ['nullable', 'string', 'max:2000'],
            'signatory_title' => ['required', 'string', 'max:120'],
        ];
    }
}
