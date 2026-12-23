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

class UpdateWebTournamentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tournamentParam = $this->route('tournament');

        $tournament = $tournamentParam instanceof Tournament
            ? $tournamentParam
            : Tournament::find($tournamentParam);

        return $tournament !== null && (int) $tournament->created_by === (int) $this->user()?->id;
    }

    public function rules(): array
    {
        return [
            'game_id'              => ['nullable', 'integer', 'exists:games,id'],
            'name'                 => ['required', 'string', 'max:100'],
            'description'          => ['nullable', 'string', 'max:2000'],
            'whatsapp_number'      => ['nullable', 'string', 'max:20', 'regex:/^\+?[\d\s\-]{7,20}$/'],
            'mode'                 => ['required', new Enum(TournamentMode::class)],
            'tournament_type'      => ['required', new Enum(TournamentType::class)],
            'max_teams'            => ['required', 'integer', 'min:2', 'max:10000'],
            'max_players_per_team' => ['required', 'integer', 'min:1', 'max:6'],
            'start_date'           => ['required', 'date'],
            'end_date'             => ['required', 'date', 'after:start_date'],
            'registration_start'   => ['nullable', 'date'],
            'registration_end'     => ['nullable', 'date', 'required_with:registration_start', 'after:registration_start'],
            'check_in_enabled'     => ['boolean'],
            'allow_substitute'     => ['boolean'],
            'auto_qualify'         => ['boolean'],
            'leaderboard_type'     => ['nullable', new Enum(LeaderboardType::class)],
            'rules'                => ['nullable', 'string', 'max:5000'],
            'status'               => ['nullable', new Enum(TournamentStatus::class)],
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
