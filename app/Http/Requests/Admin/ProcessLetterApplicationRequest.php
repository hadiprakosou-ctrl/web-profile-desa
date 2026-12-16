<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProcessLetterApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('admin');
        if (! $user) {
            return false;
        }

        $action = (string) $this->input('action', '');

        if (in_array($action, ['mark_reviewed', 'request_revision'], true)) {
            return $user->can('letters.verify') || $user->can('letters.approve');
        }

        return $user->can('letters.approve');
    }

    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['mark_reviewed', 'request_revision', 'approve', 'reject', 'complete'])],
            'official_letter_number' => ['nullable', 'string', 'max:120'],
            'issued_date' => ['nullable', 'date'],
            'admin_note' => ['nullable', 'string', 'max:800'],
            'revision_note' => ['required_if:action,request_revision', 'nullable', 'string', 'min:5', 'max:800'],
            'rejection_reason' => ['required_if:action,reject', 'nullable', 'string', 'min:5', 'max:800'],
        ];
    }

    public function attributes(): array
    {
        return [
            'official_letter_number' => 'nomor surat resmi',
            'issued_date' => 'tanggal penerbitan',
            'admin_note' => 'catatan petugas',
            'revision_note' => 'catatan perbaikan berkas',
            'rejection_reason' => 'alasan penolakan',
        ];
    }
}
