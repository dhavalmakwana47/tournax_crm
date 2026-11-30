<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Round;
use Illuminate\Foundation\Http\FormRequest;

class AutoDistributeTeamsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $roundId = $this->input('round_id');

        if (! $roundId) {
            return false;
        }

        $round = Round::with('stage.tournament')->find($roundId);

        return $round !== null && (int) $round->stage?->tournament?->created_by === (int) $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'round_id' => ['required', 'integer', 'exists:rounds,id'],
            'shuffle'  => ['sometimes', 'boolean'],
        ];
    }
}

