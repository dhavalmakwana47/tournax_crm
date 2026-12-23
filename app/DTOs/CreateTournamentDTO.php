<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\LeaderboardType;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Enums\TournamentType;

final readonly class CreateTournamentDTO
{
    public function __construct(
        public int            $gameId,
        public string         $name,
        public string         $description,
        public TournamentMode $mode,
        public TournamentType $tournamentType,
        public int            $maxTeams,
        public int            $maxPlayersPerTeam,
        public string         $startDate,
        public string         $endDate,
        public ?string        $registrationStart,
        public ?string        $registrationEnd,
        public bool           $checkInEnabled,
        public bool           $allowSubstitute,
        public bool           $autoQualify,
        public LeaderboardType $leaderboardType,
        public ?string         $rules,
        public int             $createdBy,
        public TournamentStatus $status = TournamentStatus::Draft,
        public ?string         $whatsappNumber = null,
    ) {}

    public static function fromArray(array $data, int $userId): self
    {
        return new self(
            gameId:            isset($data['game_id']) ? (int) $data['game_id'] : 0,
            name:              $data['name'],
            description:       $data['description'] ?? '',
            mode:              TournamentMode::from($data['mode']),
            tournamentType:    TournamentType::from($data['tournament_type']),
            maxTeams:          (int) $data['max_teams'],
            maxPlayersPerTeam: (int) $data['max_players_per_team'],
            startDate:         $data['start_date'],
            endDate:           $data['end_date'],
            registrationStart: $data['registration_start'] ?? null,
            registrationEnd:   $data['registration_end'] ?? null,
            checkInEnabled:    (bool) ($data['check_in_enabled'] ?? false),
            allowSubstitute:   (bool) ($data['allow_substitute'] ?? false),
            autoQualify:       (bool) ($data['auto_qualify'] ?? false),
            leaderboardType:   LeaderboardType::from($data['leaderboard_type'] ?? 'points'),
            rules:             $data['rules'] ?? null,
            createdBy:         $userId,
            status:            TournamentStatus::from($data['status'] ?? 'draft'),
            whatsappNumber:    \App\Traits\HasWhatsAppNumber::normalizeWhatsAppInput($data['whatsapp_number'] ?? null),
        );
    }

    public function withGameId(int $gameId): self
    {
        return new self(
            gameId:            $gameId,
            name:              $this->name,
            description:       $this->description,
            mode:              $this->mode,
            tournamentType:    $this->tournamentType,
            maxTeams:          $this->maxTeams,
            maxPlayersPerTeam: $this->maxPlayersPerTeam,
            startDate:         $this->startDate,
            endDate:           $this->endDate,
            registrationStart: $this->registrationStart,
            registrationEnd:   $this->registrationEnd,
            checkInEnabled:    $this->checkInEnabled,
            allowSubstitute:   $this->allowSubstitute,
            autoQualify:       $this->autoQualify,
            leaderboardType:   $this->leaderboardType,
            rules:             $this->rules,
            createdBy:         $this->createdBy,
            status:            $this->status,
            whatsappNumber:    $this->whatsappNumber,
        );
    }
}
