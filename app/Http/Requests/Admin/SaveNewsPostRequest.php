<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveNewsPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('admin');
        if (! $user) {
            return false;
        }

        return $this->route('news')
            ? $user->can('news.update') || $user->can('news.publish')
            : $user->can('news.create');
    }

    public function rules(): array
    {
        $newsId = $this->route('news')?->id;

        return [
            'category_id' => ['required', 'exists:news_categories,id'],
            'title' => ['required', 'string', 'max:200'],
            'slug' => [
                'nullable',
                'string',
                'max:220',
                'alpha_dash',
                Rule::unique('news_posts', 'slug')->ignore($newsId),
            ],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'thumbnail' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'thumbnail_alt' => ['nullable', 'string', 'max:255'],
            'is_featured' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'workflow_action' => ['required', 'in:draft,pending_review,publish,archived'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori berita wajib dipilih.',
            'title.required' => 'Judul berita wajib diisi.',
            'body.required' => 'Isi berita wajib diisi.',
            'thumbnail.mimes' => 'Thumbnail harus berformat JPG, PNG, atau WebP.',
            'thumbnail.max' => 'Ukuran thumbnail maksimal 4 MB.',
        ];
    }
}
