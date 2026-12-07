<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveGalleryAlbumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('gallery.manage') ?? false;
    }

    public function rules(): array
    {
        $albumId = $this->route('album')?->id;

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', 'alpha_dash', Rule::unique('gallery_albums', 'slug')->ignore($albumId)],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['nullable', 'string', 'max:80'],
            'event_date' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:200'],
            'cover' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'workflow_action' => ['required', 'in:draft,publish,archived'],
        ];
    }
}
