<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\AdminCommandEnum;
use App\Enums\AdminSeederEnum;
use App\Enums\RoleEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RunAdminCommandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole([
            RoleEnum::SuperAdmin->value,
            RoleEnum::Admin->value,
        ]) ?? false;
    }

    public function rules(): array
    {
        return [
            'command'      => ['required', 'string', Rule::enum(AdminCommandEnum::class)],
            'seeder_class' => [
                'nullable',
                'string',
                'required_if:command,' . AdminCommandEnum::DbSeed->value,
                Rule::enum(AdminSeederEnum::class),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'command.required'         => 'Please select a command to execute.',
            'command.enum'             => 'The selected command is not permitted.',
            'seeder_class.required_if' => 'Please select a seeder class to run.',
            'seeder_class.enum'        => 'The selected seeder class is not permitted.',
        ];
    }

    public function attributes(): array
    {
        return [
            'command'      => 'system command',
            'seeder_class' => 'seeder class',
        ];
    }
}

