<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\ParticipationRequestStatusEnum;
use App\Models\Player;
use App\Models\TournamentParticipationRequest;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class TournamentParticipationRepository implements TournamentParticipationRepositoryInterface
{
    public function findByIdOrFail(int $id): TournamentParticipationRequest
    {
        return TournamentParticipationRequest::with('tournament.settings')->findOrFail($id);
    }

    public function findByReferenceInTournament(int $tournamentId, string $referenceCode): ?TournamentParticipationRequest
    {
        return TournamentParticipationRequest::where('tournament_id', $tournamentId)
            ->whereRaw('UPPER(reference_code) = ?', [strtoupper(trim($referenceCode))])
            ->first();
    }

    public function existsByReferenceCode(string $referenceCode): bool
    {
        return TournamentParticipationRequest::where('reference_code', strtoupper(trim($referenceCode)))
            ->exists();
    }

    public function getByTournament(int $tournamentId): Collection
    {
        return TournamentParticipationRequest::with(['tournament.settings', 'approvedTeam', 'reviewer:id,name', 'user:id,name,username,avatar'])
            ->where('tournament_id', $tournamentId)
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->latest('id')
            ->get();
    }

    public function getByOrganizer(int $organizerId, ?int $tournamentId = null): Collection
    {
        return TournamentParticipationRequest::with([
            'tournament' => fn ($q) => $q->with('settings')->withCount('tournamentTeams'),
            'approvedTeam',
            'reviewer:id,name',
            'user:id,name,username,avatar',
        ])
            ->whereHas('tournament', fn ($q) => $q->where('created_by', $organizerId))
            ->when($tournamentId !== null, fn ($q) => $q->where('tournament_id', $tournamentId))
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->latest('id')
            ->get();
    }

    public function getPendingByOrganizer(int $organizerId, int $limit = 5): Collection
    {
        return TournamentParticipationRequest::with([
            'tournament' => fn ($q) => $q->with('settings')->withCount('tournamentTeams'),
            'approvedTeam',
            'reviewer:id,name',
            'user:id,name,username,avatar',
        ])
            ->where('status', ParticipationRequestStatusEnum::Pending->value)
            ->whereHas('tournament', fn ($q) => $q->where('created_by', $organizerId))
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function getByUser(int $userId): Collection
    {
        return TournamentParticipationRequest::with([
            'tournament' => fn ($query) => $query
                ->select('id', 'game_id', 'name', 'slug', 'status', 'mode', 'max_teams', 'max_players_per_team', 'start_date')
                ->with(['game:id,name,slug', 'settings'])
                ->withCount('tournamentTeams'),
            'approvedTeam:id,name,short_name',
        ])
            ->where('user_id', $userId)
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->latest('id')
            ->get();
    }

    public function countPendingByOrganizer(int $organizerId): int
    {
        return TournamentParticipationRequest::where('status', ParticipationRequestStatusEnum::Pending->value)
            ->whereHas('tournament', fn ($q) => $q->where('created_by', $organizerId))
            ->count();
    }

    public function existsPendingTeamName(int $tournamentId, string $teamName): bool
    {
        return TournamentParticipationRequest::where('tournament_id', $tournamentId)
            ->where('status', ParticipationRequestStatusEnum::Pending->value)
            ->whereRaw('LOWER(team_name) = ?', [strtolower($teamName)])
            ->exists();
    }

    public function existsPendingByUser(int $tournamentId, int $userId): bool
    {
        return TournamentParticipationRequest::where('tournament_id', $tournamentId)
            ->where('user_id', $userId)
            ->where('status', ParticipationRequestStatusEnum::Pending->value)
            ->exists();
    }

    public function findConflictingGameUids(int $tournamentId, array $gameUids, ?int $excludeRequestId = null): array
    {
        $normalized = array_values(array_unique(array_filter(array_map(
            static fn (mixed $uid): string => strtolower(trim((string) $uid)),
            $gameUids,
        ), static fn (string $uid): bool => $uid !== '')));

        if ($normalized === []) {
            return [];
        }

        $conflicts = [];

        $existingPlayers = Player::whereNotNull('game_uid')
            ->where('game_uid', '!=', '')
            ->whereHas('team.tournamentTeams', fn ($q) => $q->where('tournament_id', $tournamentId))
            ->pluck('game_uid');

        foreach ($existingPlayers as $uid) {
            $lower = strtolower(trim((string) $uid));
            if (in_array($lower, $normalized, true)) {
                $conflicts[] = $uid;
            }
        }

        $pendingRequests = TournamentParticipationRequest::where('tournament_id', $tournamentId)
            ->where('status', ParticipationRequestStatusEnum::Pending->value)
            ->when($excludeRequestId !== null, fn ($q) => $q->where('id', '!=', $excludeRequestId))
            ->get(['players']);

        foreach ($pendingRequests as $request) {
            foreach ((array) $request->players as $player) {
                $rawUid = trim((string) ($player['game_uid'] ?? ''));
                if ($rawUid !== '' && in_array(strtolower($rawUid), $normalized, true)) {
                    $conflicts[] = $rawUid;
                }
            }
        }

        return array_values(array_unique($conflicts));
    }

    public function create(array $attributes): TournamentParticipationRequest
    {
        return TournamentParticipationRequest::create($attributes);
    }

    public function markReviewed(
        TournamentParticipationRequest $request,
        ParticipationRequestStatusEnum $status,
        int $reviewerId,
        ?int $approvedTeamId = null,
        ?string $rejectionReason = null,
    ): TournamentParticipationRequest {
        $request->update([
            'status'           => $status->value,
            'reviewed_by'      => $reviewerId,
            'reviewed_at'      => now(),
            'approved_team_id' => $approvedTeamId,
            'rejection_reason' => $rejectionReason,
        ]);

        return $request->fresh(['approvedTeam', 'reviewer:id,name']);
    }
}

