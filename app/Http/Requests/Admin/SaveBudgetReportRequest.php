<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBudgetReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('admin');
        if (! $user) {
            return false;
        }

        return $this->route('budget')
            ? $user->can('budgets.update') || $user->can('budgets.publish')
            : $user->can('budgets.create');
    }

    public function rules(): array
    {
        $reportId = $this->route('budget')?->id;

        return [
            'fiscal_year' => [
                'required',
                'integer',
                'min:2000',
                'max:2100',
                Rule::unique('budget_reports', 'fiscal_year')->ignore($reportId),
            ],
            'title' => ['required', 'string', 'max:180'],
            'source_note' => ['required', 'string', 'max:255'],
            'realization_cutoff_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'workflow_action' => ['required', 'in:draft,pending_review,publish,archived'],
        ];
    }

    public function messages(): array
    {
        return [
            'fiscal_year.unique' => 'Laporan APBDes untuk tahun anggaran ini sudah tersedia. Gunakan menu Kelola pada laporan tahun tersebut.',
        ];
    }
}
