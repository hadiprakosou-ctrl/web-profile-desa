<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePublicDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('admin');
        if (! $user) {
            return false;
        }

        return $this->route('document')
            ? $user->hasAnyPermission(['documents.upload', 'documents.publish'])
            : $user->can('documents.upload');
    }

    public function rules(): array
    {
        $docId = $this->route('document')?->id;
        $isCreate = $docId === null;

        return [
            'category_id' => ['required', 'exists:document_categories,id'],
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', 'alpha_dash', Rule::unique('public_documents', 'slug')->ignore($docId)],
            'document_number' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'document_year' => ['required', 'integer', 'min:1990', 'max:2100'],
            'document_date' => ['nullable', 'date'],
            'visibility' => ['required', 'in:private,public'],
            'is_featured' => ['nullable', 'boolean'],
            'workflow_action' => ['required', 'in:draft,pending_review,publish,archived'],
            'document_file' => [$isCreate ? 'required' : 'nullable', 'file', 'mimes:pdf,docx,xlsx', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'document_file.required' => 'Berkas dokumen (PDF/DOCX/XLSX) wajib diunggah.',
            'document_file.mimes' => 'Format dokumen yang diizinkan hanya PDF, DOCX, atau XLSX.',
            'document_file.max' => 'Ukuran dokumen maksimal 10 MB.',
        ];
    }
}
