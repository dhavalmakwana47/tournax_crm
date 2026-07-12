<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\PlayerRole;
use App\Enums\PlayerStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdatePlayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => ['sometimes', 'string', 'max:100'],
            'game_uid' => ['sometimes', 'nullable', 'string', 'max:50'],
            'role'     => ['sometimes', 'nullable', new Enum(PlayerRole::class)],
            'country'  => ['sometimes', 'nullable', 'string', 'size:3'],
            'status'   => ['sometimes', new Enum(PlayerStatus::class)],
            'user_id'  => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
        ];
    }
}
