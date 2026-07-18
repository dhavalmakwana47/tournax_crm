<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Round;
use App\Enums\GroupStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $roundId = $this->input('round_id');

        if (! $roundId) {
            return false;
        }

        $round = Round::with('stage.tournament')->find($roundId);

        return $round !== null && $round->stage->tournament->created_by === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'round_id'      => ['required', 'integer', 'exists:rounds,id'],
            'name'          => ['required', 'string', 'max:10'],
            'display_order' => ['sometimes', 'integer', 'min:1'],
            'status'        => ['sometimes', Rule::enum(GroupStatus::class)],
        ];
    }
}
