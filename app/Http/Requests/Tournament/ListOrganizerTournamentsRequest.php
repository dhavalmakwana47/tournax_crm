<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\DTOs\OrganizerTournamentFilterDTO;
use App\Enums\TournamentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListOrganizerTournamentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $allowedStatuses = array_merge(
            ['all'],
            array_map(static fn (TournamentStatus $s): string => $s->value, TournamentStatus::cases()),
        );

        return [
            'status'  => ['nullable', Rule::in($allowedStatuses)],
            'search'  => ['nullable', 'string', 'max:100'],
            'game_id' => ['nullable', 'integer', 'min:1'],
            'sort'    => ['nullable', Rule::in(OrganizerTournamentFilterDTO::ALLOWED_SORTS)],
        ];
    }
}

