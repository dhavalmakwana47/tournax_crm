<?php

declare(strict_types=1);

namespace App\Http\Requests\Template;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'          => ['sometimes', 'required', 'string', 'max:255'],
            'category_type' => ['sometimes', 'nullable', 'string', 'in:slot_list,leaderboard'],
            'width'         => ['sometimes', 'nullable', 'integer', 'min:1'],
            'height'        => ['sometimes', 'nullable', 'integer', 'min:1'],
            'layers_count'  => ['sometimes', 'nullable', 'integer', 'min:0'],
            'json_data'     => ['sometimes', 'required'],
            'thumbnail'     => ['sometimes', 'nullable'],
        ];
    }
}
