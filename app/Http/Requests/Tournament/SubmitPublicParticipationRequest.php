<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\PlayerRole;
use App\Enums\RoleEnum;
use App\Services\TournamentRegistrationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitPublicParticipationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->hasRole(RoleEnum::Player->value);
    }

    public function rules(): array
    {
        $slug = (string) $this->route('slug');
        $maxPlayers = 4;

        if ($slug !== '') {
            $tournament = app(TournamentRegistrationService::class)->getPublicTournamentForForm($slug);
            $maxPlayers = max(1, (int) $tournament->max_players_per_team);
        }

        return [
            'website'            => ['nullable', 'max:0'], // Honeypot anti-bot guard
            'team_name'          => ['required', 'string', 'min:2', 'max:40'],
            'short_name'         => ['nullable', 'string', 'max:6'],
            'country'            => ['nullable', 'string', 'max:3'],
            'captain_name'       => ['required', 'string', 'min:2', 'max:60'],
            'captain_email'      => ['required', 'string', 'email:rfc', 'max:100'],
            'captain_phone'      => ['nullable', 'string', 'regex:/^\d{1,20}$/'],
            'players'            => ['required', 'array', 'min:1', 'max:' . $maxPlayers],
            'players.*.user_id'  => ['nullable', 'integer', 'exists:users,id'],
            'players.*.name'     => ['required', 'string', 'min:1', 'max:20'],
            'players.*.game_uid' => ['required', 'string', 'regex:/^\d{2,18}$/'],
            'players.*.role'     => ['required', Rule::enum(PlayerRole::class)],
            'players.*.country'  => ['nullable', 'string', 'max:3'],
        ];
    }

    public function messages(): array
    {
        return [
            'website.max'                 => 'Invalid form submission.',
            'team_name.required'          => 'Please enter your team or squad name.',
            'team_name.max'               => 'Team name must not exceed 40 characters.',
            'short_name.max'              => 'Short tag must not exceed 6 characters.',
            'captain_name.required'       => 'Please enter the captain or manager name.',
            'captain_name.max'            => 'Captain name must not exceed 60 characters.',
            'captain_email.required'      => 'Please enter a valid contact email.',
            'captain_email.email'         => 'Please provide a valid email address.',
            'captain_email.max'           => 'Captain email must not exceed 100 characters.',
            'captain_phone.regex'         => 'Phone number must contain only digits (up to 20 digits).',
            'players.required'            => 'Please add at least one player to your roster.',
            'players.max'                 => 'Roster exceeds the maximum players allowed per team for this tournament.',
            'players.*.name.required'     => 'Each player must have an in-game name (IGN).',
            'players.*.name.max'          => 'Each player IGN must not exceed 20 characters.',
            'players.*.game_uid.required' => 'Each player must have a valid numeric Game UID.',
            'players.*.game_uid.regex'    => 'Each player Game UID must contain only 2 to 18 digits (numbers only).',
            'players.*.role.required'     => 'Please choose a role for each player.',
        ];
    }

    public function attributes(): array
    {
        return [
            'team_name'          => 'team name',
            'short_name'         => 'short tag',
            'captain_name'       => 'captain name',
            'captain_email'      => 'captain email',
            'captain_phone'      => 'contact phone',
            'players.*.name'     => 'player IGN',
            'players.*.game_uid' => 'player Game UID',
            'players.*.role'     => 'player role',
        ];
    }
}
