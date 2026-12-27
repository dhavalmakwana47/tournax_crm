<?php

declare(strict_types=1);

namespace App\Http\Requests\Player;

use App\Enums\PlayerRole;
use App\Services\Player\PlayerParticipationRequestService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitPlayerParticipationRequest extends FormRequest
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
        $maxPlayers = $this->resolveMaxPlayers();

        return [
            'tournament_id' => ['required_without:slug', 'nullable', 'integer', 'min:1'],
            'slug' => ['required_without:tournament_id', 'nullable', 'string', 'max:160'],
            'team_name' => ['required', 'string', 'min:2', 'max:40'],
            'short_name' => ['nullable', 'string', 'max:6'],
            'country' => ['nullable', 'string', 'max:3'],
            'captain_name' => ['required', 'string', 'min:2', 'max:60'],
            'captain_email' => ['required', 'string', 'email:rfc', 'max:100'],
            'captain_phone' => ['nullable', 'string', 'regex:/^\d{1,20}$/'],
            'players' => ['required', 'array', 'min:1', 'max:'.$maxPlayers],
            'players.*.user_id' => ['nullable', 'integer', 'min:1'],
            'players.*.name' => ['required', 'string', 'min:1', 'max:20'],
            'players.*.game_uid' => ['required', 'string', 'regex:/^\d{2,18}$/'],
            'players.*.role' => ['required', Rule::enum(PlayerRole::class)],
            'players.*.country' => ['nullable', 'string', 'max:3'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tournament_id.required_without' => 'Provide tournament_id or slug.',
            'slug.required_without' => 'Provide tournament_id or slug.',
            'team_name.required' => 'Please enter your team or squad name.',
            'captain_name.required' => 'Please enter the captain or manager name.',
            'captain_email.required' => 'Please enter a valid contact email.',
            'captain_email.email' => 'Please provide a valid email address.',
            'captain_phone.regex' => 'Phone number must contain only digits (up to 20 digits).',
            'players.required' => 'Please add at least one player to your roster.',
            'players.max' => 'Roster exceeds the maximum players allowed per team for this tournament.',
            'players.*.name.required' => 'Each player must have an in-game name (IGN).',
            'players.*.game_uid.required' => 'Each player must have a valid numeric Game UID.',
            'players.*.game_uid.regex' => 'Each player Game UID must contain only 2 to 18 digits (numbers only).',
            'players.*.role.required' => 'Please choose a role for each player.',
        ];
    }

    private function resolveMaxPlayers(): int
    {
        $tournamentId = $this->input('tournament_id');
        $slug = $this->input('slug');

        try {
            $tournament = app(PlayerParticipationRequestService::class)->resolveTournament(
                is_numeric($tournamentId) ? (int) $tournamentId : null,
                is_string($slug) ? $slug : null,
            );

            return max(1, (int) $tournament->max_players_per_team);
        } catch (\Throwable) {
            return 4;
        }
    }
}
