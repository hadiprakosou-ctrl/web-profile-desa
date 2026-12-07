<?php

namespace App\Http\Requests\Admin;

use App\Enums\AnnouncementPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->hasAnyPermission(['announcements.manage', 'announcements.publish']) ?? false;
    }

    public function rules(): array
    {
        $announcementId = $this->route('announcement')?->id;

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => [
                'nullable',
                'string',
                'max:220',
                'alpha_dash',
                Rule::unique('announcements', 'slug')->ignore($announcementId),
            ],
            'content' => ['required', 'string'],
            'priority' => ['required', Rule::enum(AnnouncementPriority::class)],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'workflow_action' => ['required', 'in:draft,pending_review,publish,archived'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul pengumuman wajib diisi.',
            'content.required' => 'Isi pengumuman wajib diisi.',
            'ends_at.after_or_equal' => 'Tanggal berakhir harus sama dengan atau setelah tanggal mulai.',
            'attachment.mimes' => 'Lampiran harus berformat PDF, JPG, PNG, atau WebP.',
            'attachment.max' => 'Ukuran lampiran maksimal 5 MB.',
        ];
    }
}
