<?php

declare(strict_types=1);

namespace App\Http\Requests\Game;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('game');

        return [
            'name'        => ['required', 'string', 'max:100', 'unique:games,name,' . $id],
            'slug'        => ['nullable', 'string', 'max:100', 'unique:games,slug,' . $id],
            'icon_url'    => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active'   => ['nullable', 'boolean'],
        ];
    }
}
