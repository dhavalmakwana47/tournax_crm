<?php

declare(strict_types=1);

namespace App\Services\Player;

use App\DTOs\Player\TournamentCheckInDTO;
use App\Enums\TournamentStatus;
use App\Enums\TournamentTeamStatus;
use App\Exceptions\PlayerCheckInException;
use App\Models\TournamentTeam;
use App\Repositories\Contracts\PlayerCheckInRepositoryInterface;

final readonly class PlayerCheckInService
{
    public function __construct(
        private PlayerCheckInRepositoryInterface $checkInRepository,
    ) {}

    public function checkIn(int $userId, TournamentCheckInDTO $dto): TournamentTeam
    {
        $tournament = $this->checkInRepository->findTournamentWithSettingsOrFail($dto->tournamentId);

        if (! in_array($tournament->status, [TournamentStatus::Published, TournamentStatus::Live], true)) {
            throw new PlayerCheckInException('Check-in is only open for Published or Live tournaments.');
        }

        if (! (bool) ($tournament->settings?->check_in_enabled ?? false)) {
            throw new PlayerCheckInException('Check-in is disabled for this tournament.');
        }

        if (! $this->checkInRepository->userCanManageTeamCheckIn($userId, $dto->teamId, $tournament->id)) {
            throw new PlayerCheckInException('You are not authorized to check in this squad.');
        }

        $entry = $this->checkInRepository->findEntryOrFail($tournament->id, $dto->teamId);

        if ($entry->status === TournamentTeamStatus::Rejected) {
            throw new PlayerCheckInException('Rejected squads cannot check in to this tournament.');
        }

        if ($entry->status === TournamentTeamStatus::CheckedIn) {
            return $entry;
        }

        return $this->checkInRepository->markCheckedIn($entry);
    }
}

