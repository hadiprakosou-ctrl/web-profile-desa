<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAdminUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('users.manage') ?? false;
    }

    public function rules(): array
    {
        $userId = $this->route('adminUser')?->id;
        $isCreate = $userId === null;

        return [
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:80', 'alpha_dash', Rule::unique('admin_users', 'username')->ignore($userId)],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('admin_users', 'email')->ignore($userId)],
            'password' => [$isCreate ? 'required' : 'nullable', 'string', 'min:10', 'confirmed'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::exists('roles', 'name')->where('guard_name', 'admin')],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
