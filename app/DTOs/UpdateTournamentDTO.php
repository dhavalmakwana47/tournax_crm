<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class UpdateTournamentDTO
{
    public function __construct(
        public ?int    $gameId,
        public ?string $name,
        public ?string $description,
        public ?string $mode,
        public ?string $tournamentType,
        public ?int    $maxTeams,
        public ?int    $maxPlayersPerTeam,
        public ?string $startDate,
        public ?string $endDate,
        public ?string $registrationStart,
        public ?string $registrationEnd,
        public ?bool   $checkInEnabled,
        public ?bool   $allowSubstitute,
        public ?bool   $autoQualify,
        public ?string $leaderboardType,
        public ?string $rules,
        public ?string $status,
        public ?string $whatsappNumber = null,
        public bool    $hasWhatsappNumber = false,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            gameId:            isset($data['game_id']) ? (int) $data['game_id'] : null,
            name:              $data['name'] ?? null,
            description:       $data['description'] ?? null,
            mode:              $data['mode'] ?? null,
            tournamentType:    $data['tournament_type'] ?? null,
            maxTeams:          isset($data['max_teams']) ? (int) $data['max_teams'] : null,
            maxPlayersPerTeam: isset($data['max_players_per_team']) ? (int) $data['max_players_per_team'] : null,
            startDate:         $data['start_date'] ?? null,
            endDate:           $data['end_date'] ?? null,
            registrationStart: $data['registration_start'] ?? null,
            registrationEnd:   $data['registration_end'] ?? null,
            checkInEnabled:    isset($data['check_in_enabled']) ? (bool) $data['check_in_enabled'] : null,
            allowSubstitute:   isset($data['allow_substitute']) ? (bool) $data['allow_substitute'] : null,
            autoQualify:       isset($data['auto_qualify']) ? (bool) $data['auto_qualify'] : null,
            leaderboardType:   $data['leaderboard_type'] ?? null,
            rules:             $data['rules'] ?? null,
            status:            $data['status'] ?? null,
            whatsappNumber:    \App\Traits\HasWhatsAppNumber::normalizeWhatsAppInput($data['whatsapp_number'] ?? null),
            hasWhatsappNumber: array_key_exists('whatsapp_number', $data),
        );
    }
}
