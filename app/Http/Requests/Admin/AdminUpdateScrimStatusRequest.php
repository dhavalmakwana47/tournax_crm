<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\ScrimSeriesStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminUpdateScrimStatusRequest extends FormRequest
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
            'status' => ['required', 'string', Rule::in(array_map(static fn (ScrimSeriesStatus $s): string => $s->value, ScrimSeriesStatus::cases()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Please select a scrim series status.',
            'status.in'       => 'Invalid scrim series status.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => 'scrim status',
        ];
    }
}

