<?php

declare(strict_types=1);

namespace App\Http\Requests\UserRole;

use Illuminate\Foundation\Http\FormRequest;

class SyncRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'roles'   => ['required', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ];
    }
}
