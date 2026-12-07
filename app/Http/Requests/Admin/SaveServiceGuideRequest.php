<?php

namespace App\Http\Requests\Admin;

use App\Enums\ServiceGuideCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveServiceGuideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->hasAnyPermission(['services.manage', 'services.publish']) ?? false;
    }

    public function rules(): array
    {
        $guideId = $this->route('guide')?->id;

        return [
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200', Rule::unique('public_service_guides', 'slug')->ignore($guideId)],
            'category' => ['required', Rule::enum(ServiceGuideCategory::class)],
            'summary' => ['required', 'string', 'max:500'],
            'requirements_text' => ['required', 'string', 'max:4000'],
            'steps_text' => ['required', 'string', 'max:4000'],
            'estimated_duration' => ['required', 'string', 'max:100'],
            'fee_note' => ['required', 'string', 'max:120'],
            'service_hours' => ['nullable', 'string', 'max:150'],
            'form_document_id' => ['nullable', 'exists:public_documents,id'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'workflow_action' => ['required', 'in:draft,pending_review,publish,archived'],
        ];
    }
}
