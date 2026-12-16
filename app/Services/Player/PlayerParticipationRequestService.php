<?php

declare(strict_types=1);

namespace App\Services\Player;

use App\DTOs\Tournament\SubmitParticipationRequestDTO;
use App\Enums\ParticipationRequestStatusEnum;
use App\Enums\PlayerRole;
use App\Models\Tournament;
use App\Models\TournamentParticipationRequest;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Services\TournamentRegistrationService;
use BackedEnum;
use Illuminate\Database\Eloquent\Collection;

final readonly class PlayerParticipationRequestService
{
    public function __construct(
        private TournamentParticipationRepositoryInterface $participationRepository,
        private TournamentRegistrationService $registrationService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function buildTracker(int $userId): array
    {
        $requests = $this->participationRepository->getByUser($userId);

        return [
            'counts' => $this->countStatuses($requests),
            'requests' => $this->formatCollection($requests),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $savedLineups
     * @param  list<array<string, mixed>>  $gameProfiles
     * @return array<string, mixed>
     */
    public function buildRegistrationForm(
        Tournament $tournament,
        array $savedLineups = [],
        array $gameProfiles = [],
    ): array {
        $defaultGameProfile = collect($gameProfiles)
            ->first(static fn (array $profile): bool => (int) ($profile['game_id'] ?? 0) === (int) $tournament->game_id)
            ?? ($gameProfiles[0] ?? null);

        return [
            'tournament' => [
                'id' => $tournament->id,
                'name' => $tournament->name,
                'slug' => $tournament->slug,
                'game_id' => $tournament->game_id,
                'game' => $tournament->game?->name,
                'mode' => $this->enumValue($tournament->mode),
                'status' => $this->enumValue($tournament->status),
                'max_teams' => (int) $tournament->max_teams,
                'max_players_per_team' => max(1, (int) $tournament->max_players_per_team),
            ],
            'registration_summary' => $this->registrationService->registrationSummary($tournament),
            'player_roles' => PlayerRole::options(),
            'saved_lineups' => $savedLineups,
            'default_game_profile' => $defaultGameProfile,
        ];
    }

    public function resolveTournament(?int $tournamentId, ?string $slug): Tournament
    {
        if ($tournamentId !== null && $tournamentId > 0) {
            return $this->registrationService->getPublicTournamentForFormById($tournamentId);
        }

        if ($slug !== null && trim($slug) !== '') {
            return $this->registrationService->getPublicTournamentForForm(trim($slug));
        }

        throw \Illuminate\Validation\ValidationException::withMessages([
            'tournament_id' => 'Provide tournament_id or slug.',
        ]);
    }

    public function submit(int $userId, Tournament $tournament, SubmitParticipationRequestDTO $dto): TournamentParticipationRequest
    {
        return $this->registrationService->submitPublicRequest($tournament, $dto);
    }

    /**
     * @return array{found: bool, query: string, request: ?array<string, mixed>}
     */
    public function lookup(Tournament $tournament, string $referenceCode): array
    {
        return $this->registrationService->lookupStatus($tournament, $referenceCode);
    }

    /**
     * @param  Collection<int, TournamentParticipationRequest>  $requests
     * @return array{all: int, pending: int, approved: int, rejected: int}
     */
    public function countStatuses(Collection $requests): array
    {
        $pending = 0;
        $approved = 0;
        $rejected = 0;

        foreach ($requests as $request) {
            match ($request->status) {
                ParticipationRequestStatusEnum::Pending => $pending++,
                ParticipationRequestStatusEnum::Approved => $approved++,
                ParticipationRequestStatusEnum::Rejected => $rejected++,
                default => null,
            };
        }

        return [
            'all' => $requests->count(),
            'pending' => $pending,
            'approved' => $approved,
            'rejected' => $rejected,
        ];
    }

    /**
     * @param  Collection<int, TournamentParticipationRequest>  $requests
     * @return array<int, array<string, mixed>>
     */
    public function formatCollection(Collection $requests, ?int $limit = null): array
    {
        $slice = $limit !== null ? $requests->take($limit) : $requests;

        return $slice->map(fn (TournamentParticipationRequest $item): array => $this->formatItem($item))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatItem(TournamentParticipationRequest $application): array
    {
        $tournament = $application->tournament;
        $statusValue = $this->enumValue($application->status) ?? ParticipationRequestStatusEnum::Pending->value;
        $registrationOpen = $this->isRegistrationOpen($tournament);
        $players = $this->normalizePlayers((array) $application->players);

        return [
            'id' => $application->id,
            'referenceCode' => $application->reference_code ?: ('REQ-'.$application->id),
            'teamName' => $application->team_name,
            'shortName' => $application->short_name,
            'country' => $application->country,
            'captainName' => $application->captain_name,
            'captainEmail' => $application->captain_email,
            'players' => $players,
            'playerCount' => count($players),
            'status' => $statusValue,
            'statusLabel' => $this->statusLabel($statusValue),
            'rejectionReason' => $application->rejection_reason,
            'reviewedAt' => \App\Support\TimeDisplay::dateTimeCompact($application->reviewed_at),
            'reviewedAtHuman' => $application->reviewed_at?->diffForHumans(),
            'createdAt' => $application->created_at?->diffForHumans(),
            'createdAtFull' => \App\Support\TimeDisplay::dateTimeCompact($application->created_at),
            'isRegistrationOpen' => $registrationOpen,
            'resubmitUrl' => ($statusValue === ParticipationRequestStatusEnum::Rejected->value && $registrationOpen && $tournament?->slug)
                ? '/tournaments/'.$tournament->slug.'/register'
                : null,
            'approvedTeam' => $application->approvedTeam ? [
                'id' => $application->approvedTeam->id,
                'name' => $application->approvedTeam->name,
                'shortName' => $application->approvedTeam->short_name,
            ] : null,
            'tournament' => $tournament ? [
                'id' => $tournament->id,
                'name' => $tournament->name,
                'slug' => $tournament->slug,
                'game' => $tournament->game?->name,
                'mode' => $this->enumValue($tournament->mode),
                'status' => $this->enumValue($tournament->status),
                'url' => '/tournaments/'.$tournament->slug,
                'registerUrl' => '/tournaments/'.$tournament->slug.'/register',
            ] : null,
        ];
    }

    private function isRegistrationOpen(?Tournament $tournament): bool
    {
        if ($tournament === null) {
            return false;
        }

        return $this->registrationService->evaluateState($tournament)->isOpen();
    }

    /**
     * @param  array<int, mixed>  $rawPlayers
     * @return array<int, array{name: string, gameUid: ?string, role: string}>
     */
    private function normalizePlayers(array $rawPlayers): array
    {
        $normalized = [];

        foreach ($rawPlayers as $player) {
            if (! is_array($player)) {
                continue;
            }

            $name = trim((string) ($player['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $gameUid = trim((string) ($player['game_uid'] ?? ''));

            $normalized[] = [
                'name' => $name,
                'gameUid' => $gameUid !== '' ? $gameUid : null,
                'role' => strtolower(trim((string) ($player['role'] ?? 'player'))),
            ];
        }

        return $normalized;
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            ParticipationRequestStatusEnum::Approved->value => 'Accepted & Enrolled',
            ParticipationRequestStatusEnum::Rejected->value => 'Rejected',
            default => 'Pending Review',
        };
    }

    private function enumValue(mixed $value): ?string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return is_string($value) ? $value : null;
    }
}

