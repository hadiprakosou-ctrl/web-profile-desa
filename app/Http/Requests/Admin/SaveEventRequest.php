<?php

namespace App\Http\Requests\Admin;

use App\Enums\EventStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('events.manage') ?? false;
    }

    public function rules(): array
    {
        $eventId = $this->route('event')?->id;

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => [
                'nullable',
                'string',
                'max:220',
                'alpha_dash',
                Rule::unique('events', 'slug')->ignore($eventId),
            ],
            'description' => ['required', 'string'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'location' => ['nullable', 'string', 'max:200'],
            'organizer_name' => ['nullable', 'string', 'max:150'],
            'event_status' => ['required', Rule::enum(EventStatus::class)],
            'workflow_action' => ['required', 'in:draft,publish,archived'],
            'related_news_id' => ['nullable', 'exists:news_posts,id'],
            'cover' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul agenda wajib diisi.',
            'description.required' => 'Deskripsi kegiatan wajib diisi.',
            'starts_at.required' => 'Waktu mulai agenda wajib diisi.',
            'ends_at.after_or_equal' => 'Waktu selesai harus sama atau setelah waktu mulai.',
        ];
    }
}
