<?php

namespace App\Http\Requests\Admin;

use App\Enums\PpidClassification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePpidItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->hasAnyPermission(['services.manage', 'services.publish']) ?? false;
    }

    public function rules(): array
    {
        $itemId = $this->route('ppid')?->id;

        return [
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200', Rule::unique('ppid_information_items', 'slug')->ignore($itemId)],
            'classification' => ['required', Rule::enum(PpidClassification::class)],
            'responsible_unit' => ['required', 'string', 'max:120'],
            'summary' => ['required', 'string', 'max:2000'],
            'document_id' => ['nullable', 'exists:public_documents,id'],
            'external_url' => [
                'nullable',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $url = trim((string) $value);
                    if ($url === '') {
                        return;
                    }

                    $isInternalPath = str_starts_with($url, '/') && ! str_starts_with($url, '//') && ! str_contains($url, '\\');
                    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
                    $isHttpUrl = filter_var($url, FILTER_VALIDATE_URL) !== false && in_array($scheme, ['http', 'https'], true);

                    if (! $isInternalPath && ! $isHttpUrl) {
                        $fail('Tautan eksternal harus berupa URL http/https yang valid atau path internal yang diawali satu garis miring (/).');
                    }
                },
            ],
            'published_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'workflow_action' => ['required', 'in:draft,pending_review,publish,archived'],
        ];
    }
}
