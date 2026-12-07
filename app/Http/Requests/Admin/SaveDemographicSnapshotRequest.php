<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDemographicSnapshotRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('admin');
        if (! $user) {
            return false;
        }

        return $this->route('snapshot')
            ? $user->can('statistics.update') || $user->can('statistics.publish')
            : $user->can('statistics.create');
    }

    public function rules(): array
    {
        $snapshotId = $this->route('snapshot')?->id;
        $year = $this->input('period_year');

        return [
            'period_year' => ['required', 'integer', 'min:1990', 'max:2100'],
            'period_key' => [
                'required',
                'string',
                'max:30',
                Rule::unique('demographic_snapshots', 'period_key')
                    ->where('period_year', $year)
                    ->ignore($snapshotId),
            ],
            'period_date' => ['required', 'date'],
            'population_total' => ['nullable', 'integer', 'min:0'],
            'male_total' => ['nullable', 'integer', 'min:0'],
            'female_total' => ['nullable', 'integer', 'min:0'],
            'household_total' => ['nullable', 'integer', 'min:0'],
            'source_note' => ['required', 'string', 'max:255'],
            'indicator_notes' => ['nullable', 'string', 'max:2000'],
            'workflow_action' => ['required', 'in:draft,pending_review,publish,archived'],
            'privacy_review_confirmed' => ['sometimes', 'accepted'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $pop = $this->input('population_total');
            $male = $this->input('male_total');
            $female = $this->input('female_total');

            if ($pop !== null && $male !== null && $female !== null && ((int) $male + (int) $female) > (int) $pop) {
                $validator->errors()->add('population_total', 'Jumlah penduduk laki-laki + perempuan tidak boleh melebihi total penduduk.');
            }

            $snapshot = $this->route('snapshot');
            $threshold = max(2, (int) config('desa.statistics.small_cell_threshold', 5));
            if (
                $this->input('workflow_action') === 'publish'
                && $snapshot
                && $snapshot->breakdowns()->where('population_count', '<', $threshold)->exists()
                && ! $this->boolean('privacy_review_confirmed')
            ) {
                $validator->errors()->add('privacy_review_confirmed', 'Konfirmasikan telaah privasi rincian kecil sebelum menerbitkan statistik.');
            }
        });
    }
}
