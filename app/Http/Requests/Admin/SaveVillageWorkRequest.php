<?php

namespace App\Http\Requests\Admin;

use App\Enums\VillageWorkStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveVillageWorkRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('admin');
        if (! $user) {
            return false;
        }

        return $this->route('work')
            ? $user->can('works.update') || $user->can('works.publish')
            : $user->can('works.create') || $user->can('works.publish');
    }

    public function rules(): array
    {
        $workId = $this->route('work')?->id;

        return [
            'fiscal_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'budget_report_id' => ['nullable', 'exists:budget_reports,id'],
            'administrative_unit_id' => ['nullable', 'exists:administrative_units,id'],
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200', Rule::unique('village_works', 'slug')->ignore($workId)],
            'sector' => ['required', 'string', 'max:100'],
            'location_note' => ['required', 'string', 'max:200'],
            'executor_name' => ['required', 'string', 'max:120'],
            'funding_source' => ['required', 'string', 'max:120'],
            'budget_amount' => ['required', 'integer', 'min:0'],
            'realized_amount' => ['required', 'integer', 'min:0'],
            'physical_progress_pct' => ['required', 'integer', 'min:0', 'max:100'],
            'work_status' => ['required', Rule::enum(VillageWorkStatus::class)],
            'start_date' => ['nullable', 'date'],
            'target_end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'completed_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:5000'],
            'before_media' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'after_media' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'workflow_action' => ['required', 'in:draft,pending_review,publish,archived'],
        ];
    }
}
