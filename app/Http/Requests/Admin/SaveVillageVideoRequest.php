<?php

namespace App\Http\Requests\Admin;

use App\Models\VillageVideo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveVillageVideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('videos.manage') ?? false;
    }

    public function rules(): array
    {
        $videoId = $this->route('video')?->id;

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', 'alpha_dash', Rule::unique('village_videos', 'slug')->ignore($videoId)],
            'description' => ['nullable', 'string', 'max:2000'],
            'external_url' => ['required', 'url', 'max:500'],
            'duration_seconds' => ['nullable', 'integer', 'min:1', 'max:86400'],
            'is_featured' => ['nullable', 'boolean'],
            'workflow_action' => ['required', 'in:draft,publish,archived'],
            'thumbnail' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $url = (string) $this->input('external_url', '');
            if ($url !== '' && VillageVideo::extractYoutubeId($url) === null) {
                $validator->errors()->add('external_url', 'Tautan video hanya mendukung domain resmi YouTube (youtube.com / youtu.be) dengan ID video valid.');
            }
        });
    }
}
