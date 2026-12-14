<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\PollStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTournamentPollStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(PollStatus::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Please specify whether the poll should be active or closed.',
        ];
    }

    public function attributes(): array
    {
        return [
            'status' => 'poll status',
        ];
    }
}

