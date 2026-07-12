<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\PlayerRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StorePlayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:100'],
            'game_uid' => ['nullable', 'string', 'max:50'],
            'role'     => ['nullable', new Enum(PlayerRole::class)],
            'country'  => ['nullable', 'string', 'size:3'],
            'user_id'  => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
