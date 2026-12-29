<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\ScrimSeriesStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminScrimFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status'  => ['nullable', 'string', Rule::in(array_map(static fn (ScrimSeriesStatus $s): string => $s->value, ScrimSeriesStatus::cases()))],
            'game_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.in' => 'Invalid scrim series status filter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status'  => 'status',
            'game_id' => 'game',
        ];
    }
}

