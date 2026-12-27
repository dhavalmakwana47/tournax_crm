<?php

declare(strict_types=1);

namespace App\Http\Requests\Player;

use App\Enums\ParticipationRequestStatusEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListPlayerParticipationRequestsRequest extends FormRequest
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
            'status' => ['nullable', 'string', Rule::in([
                'all',
                ParticipationRequestStatusEnum::Pending->value,
                ParticipationRequestStatusEnum::Approved->value,
                ParticipationRequestStatusEnum::Rejected->value,
            ])],
            'page' => ['nullable', 'integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }
}
