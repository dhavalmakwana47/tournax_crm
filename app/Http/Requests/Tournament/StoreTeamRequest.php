<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tournamentId = $this->route('tournament')?->id;

        return [
            'name'       => [
                'required',
                'string',
                'max:100',
                Rule::notIn(
                    Team::whereHas('tournamentTeams', fn ($q) => $q->where('tournament_id', $tournamentId))
                        ->pluck('name')
                        ->map(fn ($n) => strtolower($n))
                        ->all()
                ),
            ],
            'short_name' => ['nullable', 'string', 'max:10'],
            'country'    => ['nullable', 'string', 'size:3'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.not_in' => 'A team with this name is already registered in this tournament.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => strtolower($this->input('name', ''))]);
    }
}
