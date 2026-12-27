<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\LeaderboardType;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Enums\TournamentType;
use App\Models\Tournament;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateTournamentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tournament = Tournament::find($this->input('tournament_id'));

        return $tournament !== null && $tournament->created_by === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'tournament_id'        => ['required', 'integer', 'exists:tournaments,id'],
            'game_id'              => ['sometimes', 'integer', 'exists:games,id'],
            'name'                 => ['sometimes', 'string', 'max:100'],
            'description'          => ['sometimes', 'nullable', 'string', 'max:2000'],
            'whatsapp_number'      => ['sometimes', 'nullable', 'string', 'max:20', 'regex:/^\+?[\d\s\-]{7,20}$/'],
            'mode'                 => ['sometimes', new Enum(TournamentMode::class)],
            'tournament_type'      => ['sometimes', new Enum(TournamentType::class)],
            'max_teams'            => ['sometimes', 'integer', 'min:2', 'max:10000'],
            'max_players_per_team' => ['sometimes', 'integer', 'min:1', 'max:6'],
            'start_date'           => ['sometimes', 'date'],
            'end_date'             => ['sometimes', 'date', 'after:start_date'],
            'registration_start'   => ['sometimes', 'nullable', 'date'],
            'registration_end'     => ['sometimes', 'nullable', 'date', 'after:registration_start'],
            'check_in_enabled'     => ['sometimes', 'boolean'],
            'allow_substitute'     => ['sometimes', 'boolean'],
            'auto_qualify'         => ['sometimes', 'boolean'],
            'leaderboard_type'     => ['sometimes', 'nullable', new Enum(LeaderboardType::class)],
            'rules'                => ['sometimes', 'nullable', 'string', 'max:5000'],
            'status'               => ['sometimes', new Enum(TournamentStatus::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'end_date.after'         => 'End date must be after start date.',
            'registration_end.after' => 'Registration end must be after registration start.',
            'whatsapp_number.regex'  => 'Please enter a valid WhatsApp number with country code (e.g. +919876543210).',
        ];
    }
}
