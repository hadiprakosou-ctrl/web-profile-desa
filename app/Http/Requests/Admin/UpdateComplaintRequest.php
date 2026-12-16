<?php

namespace App\Http\Requests\Admin;

use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('complaints.manage') ?? false;
    }

    public function rules(): array
    {
        $maxKb = max(512, min(5120, (int) config('desa.complaints.max_attachment_kb', 4096)));

        return [
            'status' => ['required', Rule::in(array_column(ComplaintStatus::cases(), 'value'))],
            'priority' => ['required', Rule::in(array_column(ComplaintPriority::cases(), 'value'))],
            'public_note' => ['nullable', 'string', 'max:500'],
            'admin_response' => ['nullable', 'string', 'max:2000'],
            'internal_note' => ['nullable', 'string', 'max:1500'],
            'rejection_reason' => ['required_if:status,rejected', 'nullable', 'string', 'max:800'],
            'is_public_summary' => ['nullable', 'boolean'],
            'resolution_attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', "max:{$maxKb}"],
        ];
    }
}
