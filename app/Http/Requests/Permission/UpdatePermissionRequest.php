<?php

declare(strict_types=1);

namespace App\Http\Requests\Permission;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'       => ['required', 'string', 'max:100', 'unique:permissions,name,' . $this->route('permission'), 'regex:/^[a-z]+\.[a-z]+$/'],
            'guard_name' => ['sometimes', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'Permission name must follow the format: module.action (e.g. users.view)',
        ];
    }
}
