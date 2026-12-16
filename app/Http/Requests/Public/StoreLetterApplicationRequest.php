<?php

namespace App\Http\Requests\Public;

use App\Models\LetterType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLetterApplicationRequest extends FormRequest
{
    private ?LetterType $resolvedType = null;

    public function authorize(): bool
    {
        return true;
    }

    public function letterType(): LetterType
    {
        if ($this->resolvedType === null) {
            $slug = (string) $this->route('slug');
            $this->resolvedType = LetterType::query()
                ->active()
                ->with('requirements')
                ->where('slug', $slug)
                ->firstOrFail();
        }

        return $this->resolvedType;
    }

    public function rules(): array
    {
        $type = $this->letterType();
        $rules = [
            'applicant_name' => ['required', 'string', 'min:3', 'max:120'],
            'nik' => ['required', 'digits:16'],
            'kk_number' => ['required', 'digits:16'],
            'birth_place' => ['required', 'string', 'min:2', 'max:80'],
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'address' => ['required', 'string', 'min:8', 'max:500'],
            'whatsapp_number' => ['required', 'string', 'regex:/^(08|628|\+628)[0-9]{7,13}$/'],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'purpose' => ['required', 'string', 'min:5', 'max:500'],
            'applicant_note' => ['nullable', 'string', 'max:600'],
        ];

        foreach ($type->fieldDefinitions() as $field) {
            $key = (string) ($field['key'] ?? '');
            if ($key === '') {
                continue;
            }
            $fieldPath = 'fields.'.$key;
            $requiredRule = ($field['required'] ?? false) ? 'required' : 'nullable';
            $fieldType = (string) ($field['type'] ?? 'text');

            if ($fieldType === 'select') {
                $options = array_values(is_array($field['options'] ?? null) ? $field['options'] : []);
                $rules[$fieldPath] = [$requiredRule, 'string', Rule::in($options)];
            } elseif ($fieldType === 'number') {
                $min = (int) ($field['min'] ?? 0);
                $max = (int) ($field['max'] ?? 1000000000);
                $rules[$fieldPath] = [$requiredRule, 'numeric', "min:{$min}", "max:{$max}"];
            } elseif ($fieldType === 'date' || $fieldType === 'datetime-local') {
                $rules[$fieldPath] = [$requiredRule, 'date'];
            } elseif ($fieldType === 'nik' || $fieldType === 'kk') {
                $rules[$fieldPath] = [$requiredRule, 'digits:16'];
            } elseif ($fieldType === 'repeater') {
                $rules[$fieldPath] = [$requiredRule, 'array', 'min:1', 'max:25'];
                $rules[$fieldPath.'.*'] = ['required', 'array'];
                foreach (($field['columns'] ?? []) as $col) {
                    $colKey = (string) ($col['key'] ?? '');
                    if ($colKey !== '') {
                        $colRule = in_array($colKey, ['nama', 'hubungan'], true) ? 'required' : 'nullable';
                        $rules[$fieldPath.'.*.'.$colKey] = [$colRule, 'string', 'max:200'];
                    }
                }
            } else {
                $max = (int) ($field['max'] ?? 500);
                $rules[$fieldPath] = [$requiredRule, 'string', "max:{$max}"];
            }
        }

        foreach ($type->requirements as $req) {
            $docPath = 'documents.'.$req->code;
            $maxKb = max(512, min(5120, (int) $req->max_size_kb));
            $rules[$docPath] = [
                $req->is_required ? 'required' : 'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                "max:{$maxKb}",
            ];
        }

        return $rules;
    }

    public function attributes(): array
    {
        $type = $this->letterType();
        $attrs = [
            'applicant_name' => 'Nama lengkap',
            'nik' => 'NIK',
            'kk_number' => 'Nomor KK',
            'birth_place' => 'Tempat lahir',
            'birth_date' => 'Tanggal lahir',
            'gender' => 'Jenis kelamin',
            'address' => 'Alamat lengkap',
            'whatsapp_number' => 'Nomor WhatsApp',
            'purpose' => 'Keperluan pengajuan',
        ];

        foreach ($type->fieldDefinitions() as $field) {
            $key = (string) ($field['key'] ?? '');
            if ($key !== '') {
                $attrs['fields.'.$key] = (string) ($field['label'] ?? $key);
            }
        }

        foreach ($type->requirements as $req) {
            $attrs['documents.'.$req->code] = $req->label;
        }

        return $attrs;
    }
}
