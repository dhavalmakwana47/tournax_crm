<?php

declare(strict_types=1);

namespace App\Services\Player;

use App\Enums\TournamentStatus;
use App\Enums\TournamentTeamStatus;
use App\Models\GameMatch;
use App\Models\Tournament;
use App\Models\TournamentTeam;
use BackedEnum;

final readonly class MatchRoomVaultFormatter
{
    /**
     * @return array<string, mixed>
     */
    public function format(GameMatch $match, ?Tournament $tournament, ?TournamentTeam $entry): array
    {
        $checkInEnabled = (bool) ($tournament?->settings?->check_in_enabled ?? false);
        $tournamentStatus = $this->enumValue($tournament?->status);
        $entryStatus = $this->enumValue($entry?->status);
        $isCheckedIn = $entryStatus === TournamentTeamStatus::CheckedIn->value;
        $isRejected = $entryStatus === TournamentTeamStatus::Rejected->value;

        $isOpenTournament = in_array($tournamentStatus, [
            TournamentStatus::Published->value,
            TournamentStatus::Live->value,
        ], true);

        $canCheckIn = $checkInEnabled
            && $entry !== null
            && ! $isCheckedIn
            && ! $isRejected
            && $isOpenTournament;

        $roomPublished = $match->hasPublishedRoom();
        $canViewRoom = $roomPublished && (! $checkInEnabled || $isCheckedIn);

        return [
            'checkInRequired' => $checkInEnabled,
            'entryStatus'     => $entryStatus,
            'isCheckedIn'     => $isCheckedIn,
            'canCheckIn'      => $canCheckIn,
            'roomPublished'   => $roomPublished,
            'canViewRoom'     => $canViewRoom,
            'roomId'          => $canViewRoom ? $match->room_id : null,
            'roomPassword'    => $canViewRoom ? $match->room_password : null,
            'roomPublishedAt' => $match->room_published_at?->diffForHumans(),
        ];
    }

    private function enumValue(mixed $value): ?string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return is_string($value) ? $value : null;
    }
}

