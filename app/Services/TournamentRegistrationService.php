<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\CreatePlayerDTO;
use App\DTOs\CreateTeamDTO;
use App\DTOs\Tournament\SubmitParticipationRequestDTO;
use App\Enums\ParticipationRequestStatusEnum;
use App\Enums\TournamentRegistrationStateEnum;
use App\Enums\TournamentStatus;
use App\Enums\TournamentTeamStatus;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentParticipationRequest;
use App\Models\TournamentSetting;
use App\Models\User;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class TournamentRegistrationService
{
    public function __construct(
        private TournamentRepositoryInterface $tournamentRepository,
        private TeamRepositoryInterface $teamRepository,
        private TournamentParticipationRepositoryInterface $participationRepository,
    ) {}

    public function evaluateState(Tournament $tournament, ?CarbonInterface $now = null): TournamentRegistrationStateEnum
    {
        $now ??= now();

        if ($tournament->status !== TournamentStatus::Published) {
            return TournamentRegistrationStateEnum::TournamentClosed;
        }

        $settings = $tournament->settings;
        if (! $settings || $settings->registration_start === null || $settings->registration_end === null) {
            return TournamentRegistrationStateEnum::NotConfigured;
        }

        if (! (bool) $settings->registration_form_enabled) {
            return TournamentRegistrationStateEnum::Deactivated;
        }

        if ($now->lt($settings->registration_start)) {
            return TournamentRegistrationStateEnum::Upcoming;
        }

        if ($now->gt($settings->registration_end)) {
            return TournamentRegistrationStateEnum::Expired;
        }

        $joinedCount = $this->resolvedJoinedCount($tournament);
        if ((int) $tournament->max_teams > 0 && $joinedCount >= (int) $tournament->max_teams) {
            return TournamentRegistrationStateEnum::Full;
        }

        return TournamentRegistrationStateEnum::Open;
    }

    /**
     * @return array<string, mixed>
     */
    public function registrationSummary(Tournament $tournament, ?CarbonInterface $now = null): array
    {
        $state = $this->evaluateState($tournament, $now);
        $joinedCount = $this->resolvedJoinedCount($tournament);
        $maxTeams = (int) $tournament->max_teams;
        $settings = $tournament->settings;

        return [
            'state'                => $state->value,
            'is_open'              => $state->isOpen(),
            'public_label'         => $state->publicLabel(),
            'organizer_label'      => $state->organizerLabel(),
            'form_enabled'         => (bool) ($settings?->registration_form_enabled ?? false),
            'has_window'           => $settings?->registration_start !== null && $settings?->registration_end !== null,
            'registration_start'   => $settings?->registration_start?->toISOString(),
            'registration_end'     => $settings?->registration_end?->toISOString(),
            'max_teams'            => $maxTeams,
            'joined_teams_count'   => $joinedCount,
            'remaining_slots'      => max(0, $maxTeams - $joinedCount),
            'max_players_per_team' => max(1, (int) $tournament->max_players_per_team),
            'allow_substitute'     => (bool) ($settings?->allow_substitute ?? false),
            'public_register_url'  => $tournament->slug ? '/tournaments/' . $tournament->slug . '/register' : null,
        ];
    }

    public function getPublicTournamentForForm(string $slug): Tournament
    {
        return $this->tournamentRepository->findPublicRegistrationBySlug($slug);
    }

    public function listParticipationRequests(int $tournamentId): Collection
    {
        return $this->participationRepository->getByTournament($tournamentId);
    }

    public function listOrganizerParticipationRequests(int $organizerId, ?int $tournamentId = null): Collection
    {
        return $this->participationRepository->getByOrganizer($organizerId, $tournamentId);
    }

    public function listOrganizerTournamentsForRegistration(int $organizerId): Collection
    {
        return $this->tournamentRepository->getByUserWithRegistrationMeta($organizerId);
    }

    public function toggleRegistration(Tournament $tournament, bool $enabled): TournamentSetting
    {
        $settings = $tournament->settings;

        if ($enabled) {
            if ($tournament->status !== TournamentStatus::Published) {
                throw ValidationException::withMessages([
                    'enabled' => 'Tournament must be Published before activating the open participation form.',
                ]);
            }

            if (! $settings || $settings->registration_start === null || $settings->registration_end === null) {
                throw ValidationException::withMessages([
                    'enabled' => 'Please configure the Player Registration Window (opens and closes dates) before activating the registration link.',
                ]);
            }
        }

        if (! $settings) {
            return TournamentSetting::create([
                'tournament_id'             => $tournament->id,
                'registration_form_enabled' => $enabled,
            ]);
        }

        $settings->update(['registration_form_enabled' => $enabled]);

        return $settings->fresh();
    }

    public function submitPublicRequest(
        Tournament $tournament,
        SubmitParticipationRequestDTO $dto,
    ): TournamentParticipationRequest {
        return DB::transaction(function () use ($tournament, $dto): TournamentParticipationRequest {
            $lockedTournament = $this->tournamentRepository->lockForRegistration($tournament->id);
            $state = $this->evaluateState($lockedTournament);

            if (! $state->isOpen()) {
                throw ValidationException::withMessages([
                    'registration' => $this->closedSubmissionMessage($state),
                ]);
            }

            $maxPlayers = max(1, (int) $lockedTournament->max_players_per_team);
            $playerCount = count($dto->players);
            if ($playerCount < 1 || $playerCount > $maxPlayers) {
                throw ValidationException::withMessages([
                    'players' => "Roster must include between 1 and {$maxPlayers} player(s) for this tournament.",
                ]);
            }

            if (
                $this->teamRepository->existsByNameInTournament($dto->teamName, $lockedTournament->id)
                || $this->participationRepository->existsPendingTeamName($lockedTournament->id, $dto->teamName)
            ) {
                throw ValidationException::withMessages([
                    'team_name' => "Team '{$dto->teamName}' already exists or has a pending request for this tournament.",
                ]);
            }

            $this->assertNoDuplicatePlayers($lockedTournament->id, $dto);

            return $this->participationRepository->create([
                'tournament_id' => $lockedTournament->id,
                'team_name'     => $dto->teamName,
                'short_name'    => $dto->shortName,
                'country'       => $dto->country,
                'captain_name'  => $dto->captainName,
                'captain_email' => $dto->captainEmail,
                'captain_phone' => $dto->captainPhone,
                'players'       => array_map(
                    static fn ($player): array => $player->toArray(),
                    $dto->players,
                ),
                'status'        => ParticipationRequestStatusEnum::Pending->value,
            ]);
        });
    }

    public function approveRequest(TournamentParticipationRequest $participationRequest, User $organizer): Team
    {
        return DB::transaction(function () use ($participationRequest, $organizer): Team {
            $lockedTournament = $this->tournamentRepository->lockForRegistration($participationRequest->tournament_id);

            if ((int) $lockedTournament->created_by !== (int) $organizer->id) {
                abort(403, 'Unauthorized access to this tournament.');
            }

            $freshRequest = $this->participationRepository->findByIdOrFail($participationRequest->id);
            if ($freshRequest->status !== ParticipationRequestStatusEnum::Pending) {
                throw ValidationException::withMessages([
                    'request_id' => 'This participation request has already been reviewed.',
                ]);
            }

            $joinedCount = $this->tournamentRepository->countRegisteredTeams($lockedTournament->id);
            if ((int) $lockedTournament->max_teams > 0 && $joinedCount >= (int) $lockedTournament->max_teams) {
                throw ValidationException::withMessages([
                    'request_id' => "Tournament is full ({$lockedTournament->max_teams} / {$lockedTournament->max_teams} teams). Cannot approve more teams.",
                ]);
            }

            if ($this->teamRepository->existsByNameInTournament($freshRequest->team_name, $lockedTournament->id)) {
                throw ValidationException::withMessages([
                    'request_id' => "A team named '{$freshRequest->team_name}' is already in this tournament.",
                ]);
            }

            $teamDto = new CreateTeamDTO(
                name:      $freshRequest->team_name,
                shortName: $freshRequest->short_name,
                country:   $freshRequest->country,
                createdBy: (int) $organizer->id,
            );

            $team = $this->teamRepository->create($teamDto);
            $this->teamRepository->registerToTournament(
                $team->id,
                $lockedTournament->id,
                TournamentTeamStatus::Approved,
            );

            $maxPlayers = max(1, (int) $lockedTournament->max_players_per_team);
            $players = array_slice((array) $freshRequest->players, 0, $maxPlayers);

            foreach ($players as $playerData) {
                if (! is_array($playerData) || trim((string) ($playerData['name'] ?? '')) === '') {
                    continue;
                }

                $playerDto = CreatePlayerDTO::fromArray(
                    $playerData,
                    $team->id,
                    (int) $organizer->id,
                );
                $this->teamRepository->addPlayer($playerDto);
            }

            $this->participationRepository->markReviewed(
                request:        $freshRequest,
                status:         ParticipationRequestStatusEnum::Approved,
                reviewerId:     (int) $organizer->id,
                approvedTeamId: $team->id,
            );

            return $this->teamRepository->findWithPlayers($team->id);
        });
    }

    public function rejectRequest(
        TournamentParticipationRequest $participationRequest,
        User $organizer,
        ?string $reason = null,
    ): TournamentParticipationRequest {
        if ((int) $participationRequest->tournament?->created_by !== (int) $organizer->id) {
            abort(403, 'Unauthorized access to this tournament.');
        }

        if ($participationRequest->status !== ParticipationRequestStatusEnum::Pending) {
            throw ValidationException::withMessages([
                'request_id' => 'This participation request has already been reviewed.',
            ]);
        }

        $trimmedReason = $reason !== null ? trim($reason) : null;

        return $this->participationRepository->markReviewed(
            request:         $participationRequest,
            status:          ParticipationRequestStatusEnum::Rejected,
            reviewerId:      (int) $organizer->id,
            rejectionReason: $trimmedReason !== '' ? $trimmedReason : null,
        );
    }

    private function resolvedJoinedCount(Tournament $tournament): int
    {
        if (isset($tournament->tournament_teams_count)) {
            return (int) $tournament->tournament_teams_count;
        }

        return $tournament->relationLoaded('tournamentTeams')
            ? $tournament->tournamentTeams->count()
            : $this->tournamentRepository->countRegisteredTeams($tournament->id);
    }

    private function closedSubmissionMessage(TournamentRegistrationStateEnum $state): string
    {
        return match ($state) {
            TournamentRegistrationStateEnum::Upcoming => 'Registration has not opened yet for this tournament.',
            TournamentRegistrationStateEnum::Full     => 'Maximum team slots have already been filled.',
            default                                   => 'Registration is currently closed for this tournament.',
        };
    }

    private function assertNoDuplicatePlayers(int $tournamentId, SubmitParticipationRequestDTO $dto): void
    {
        $seenUids = [];
        $gameUids = [];

        foreach ($dto->players as $index => $player) {
            if ($player->gameUid === null) {
                continue;
            }

            $lower = strtolower($player->gameUid);
            if (in_array($lower, $seenUids, true)) {
                throw ValidationException::withMessages([
                    "players.{$index}.game_uid" => "Duplicate Game UID '{$player->gameUid}' inside your roster.",
                ]);
            }

            $seenUids[] = $lower;
            $gameUids[] = $player->gameUid;
        }

        $conflicts = $this->participationRepository->findConflictingGameUids($tournamentId, $gameUids);
        if ($conflicts !== []) {
            throw ValidationException::withMessages([
                'players' => 'Player Game UID (' . implode(', ', $conflicts) . ') is already registered or pending in this tournament.',
            ]);
        }
    }
}

