<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\RoleEnum;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAiSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole([RoleEnum::SuperAdmin->value, RoleEnum::Admin->value]) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'gemini_enabled' => ['sometimes', 'boolean'],
            'tournament_copilot_enabled' => ['sometimes', 'boolean'],
            'daily_global_limit' => ['required', 'integer', 'min:0', 'max:1000000'],
            'monthly_global_limit' => ['required', 'integer', 'min:0', 'max:10000000'],
            'daily_per_organizer_limit' => ['required', 'integer', 'min:0', 'max:100000'],
            'monthly_token_limit' => ['required', 'integer', 'min:0', 'max:1000000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'daily_global_limit.min'        => 'Limits must be 0 (unlimited) or a positive integer.',
            'monthly_global_limit.min'      => 'Limits must be 0 (unlimited) or a positive integer.',
            'daily_per_organizer_limit.min' => 'Limits must be 0 (unlimited) or a positive integer.',
            'monthly_token_limit.min'       => 'Limits must be 0 (unlimited) or a positive integer.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'gemini_enabled' => 'Google Gemini AI OCR toggle',
            'tournament_copilot_enabled' => 'Tournament Setup Copilot toggle',
            'daily_global_limit' => 'daily AI scan limit',
            'monthly_global_limit' => 'monthly AI scan limit',
            'daily_per_organizer_limit' => 'per-organizer daily limit',
            'monthly_token_limit' => 'monthly token limit',
        ];
    }
}

