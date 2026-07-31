<?php

declare(strict_types=1);

namespace App\Http\Requests\Template;

use Illuminate\Foundation\Http\FormRequest;

class StoreTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'          => ['required', 'string', 'max:255'],
            'category_type' => ['nullable', 'string', 'in:slot_list,leaderboard'],
            'width'         => ['nullable', 'integer', 'min:1'],
            'height'        => ['nullable', 'integer', 'min:1'],
            'layers_count'  => ['nullable', 'integer', 'min:0'],
            'json_data'     => ['required'],
            'thumbnail'     => ['nullable'], // can be string URL or file
        ];
    }
}
