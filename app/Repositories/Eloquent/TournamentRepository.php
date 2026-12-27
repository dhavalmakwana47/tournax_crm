<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\CreateTournamentDTO;
use App\DTOs\OrganizerTournamentFilterDTO;
use App\DTOs\UpdateTournamentDTO;
use App\Enums\ParticipationRequestStatusEnum;
use App\Enums\TournamentStatus;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TournamentRepository implements TournamentRepositoryInterface
{
    public function create(CreateTournamentDTO $dto): Tournament
    {
        return \DB::transaction(function () use ($dto): Tournament {
            $tournament = Tournament::create([
                'game_id' => $dto->gameId,
                'name' => $dto->name,
                'slug' => Str::slug($dto->name).'-'.Str::random(6),
                'description' => $dto->description,
                'whatsapp_number' => $dto->whatsappNumber,
                'mode' => $dto->mode,
                'tournament_type' => $dto->tournamentType,
                'status' => $dto->status,
                'max_teams' => $dto->maxTeams,
                'max_players_per_team' => $dto->maxPlayersPerTeam,
                'start_date' => $dto->startDate,
                'end_date' => $dto->endDate,
                'created_by' => $dto->createdBy,
            ]);

            $tournament->settings()->create([
                'registration_start' => $dto->registrationStart,
                'registration_end' => $dto->registrationEnd,
                'check_in_enabled' => $dto->checkInEnabled,
                'allow_substitute' => $dto->allowSubstitute,
                'auto_qualify' => $dto->autoQualify,
                'leaderboard_type' => $dto->leaderboardType,
                'rules' => $dto->rules,
            ]);

            return $tournament->refresh()->load('settings', 'game');
        });
    }

    public function paginateByUser(int $userId, int $perPage, ?string $status = null, array $with = []): LengthAwarePaginator
    {
        return Tournament::with($with)
            ->withCount('tournamentTeams')
            ->where('created_by', $userId)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate($perPage);
    }

    public function paginateOrganizerFiltered(
        int $userId,
        int $perPage,
        OrganizerTournamentFilterDTO $filters,
        array $with = [],
    ): LengthAwarePaginator {
        $query = Tournament::with($with)
            ->withCount([
                'tournamentTeams',
                'participationRequests as pending_requests_count' => fn ($q) => $q->where(
                    'status',
                    ParticipationRequestStatusEnum::Pending->value,
                ),
            ])
            ->where('created_by', $userId)
            ->when($filters->status !== null, fn ($q) => $q->where('status', $filters->status))
            ->when($filters->gameId !== null, fn ($q) => $q->where('game_id', $filters->gameId))
            ->when($filters->search !== null, function ($q) use ($filters): void {
                $term = '%'.$filters->search.'%';
                $q->where(function ($inner) use ($term): void {
                    $inner->where('name', 'like', $term)
                        ->orWhere('slug', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhereHas('game', fn ($g) => $g->where('name', 'like', $term));
                });
            });

        match ($filters->sort) {
            'start_date' => $query->orderByRaw('CASE WHEN start_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('start_date')
                ->latest('id'),
            'capacity' => $query->orderByDesc('tournament_teams_count')
                ->orderByDesc('max_teams')
                ->latest('id'),
            'name' => $query->orderBy('name')->latest('id'),
            default => $query->latest('id'),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    public function findById(int $id): Tournament
    {
        return Tournament::with(['game', 'settings'])->findOrFail($id);
    }

    public function listOwnedNameIndex(int $organizerId): Collection
    {
        return Tournament::query()
            ->select(['id', 'name', 'created_by', 'max_teams', 'mode', 'tournament_type', 'game_id'])
            ->where('created_by', $organizerId)
            ->orderByDesc('id')
            ->get();
    }

    public function findOwnedById(int $organizerId, int $tournamentId): ?Tournament
    {
        return Tournament::query()
            ->with([
                'game',
                'settings',
                'stages' => static fn ($q) => $q->orderBy('order')->with([
                    'rounds' => static fn ($r) => $r->orderBy('round_number')->with([
                        'groups' => static fn ($g) => $g->orderBy('display_order')->with([
                            'matches',
                            'pointSystems.rules',
                        ]),
                    ]),
                ]),
            ])
            ->where('created_by', $organizerId)
            ->whereKey($tournamentId)
            ->first();
    }

    public function findPublicRegistrationBySlug(string $slug): Tournament
    {
        return Tournament::with(['game', 'settings', 'creator.organization.links'])
            ->withCount('tournamentTeams')
            ->where('slug', $slug)
            ->firstOrFail();
    }

    public function findPublicRegistrationById(int $tournamentId): Tournament
    {
        return Tournament::with(['game', 'settings', 'creator.organization.links'])
            ->withCount('tournamentTeams')
            ->whereKey($tournamentId)
            ->firstOrFail();
    }

    public function lockForRegistration(int $tournamentId): Tournament
    {
        return Tournament::with('settings')
            ->whereKey($tournamentId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function countRegisteredTeams(int $tournamentId): int
    {
        return Tournament::findOrFail($tournamentId)->tournamentTeams()->count();
    }

    public function paginatePublic(
        int $perPage,
        ?string $status = null,
        ?string $search = null,
        ?int $gameId = null,
        ?bool $registrationOpen = null,
        ?int $participatedUserId = null,
    ): LengthAwarePaginator {
        $allowedStatuses = [
            TournamentStatus::Published->value,
            TournamentStatus::Live->value,
            TournamentStatus::Completed->value,
        ];

        return Tournament::with(['game', 'settings', 'creator.organization.links'])
            ->withCount(['tournamentTeams', 'stages'])
            ->whereIn('status', $allowedStatuses)
            ->when(
                $status !== null && in_array($status, $allowedStatuses, true),
                fn ($q) => $q->where('status', $status),
            )
            ->when($gameId !== null, fn ($q) => $q->where('game_id', $gameId))
            ->when($search !== null && trim($search) !== '', function ($query) use ($search): void {
                $term = '%'.trim($search).'%';
                $query->where(function ($subQuery) use ($term): void {
                    $subQuery->where('name', 'like', $term)
                        ->orWhereHas('creator.organization', fn ($org) => $org->where('name', 'like', $term));
                });
            })
            ->when($participatedUserId !== null, function ($q) use ($participatedUserId): void {
                $q->where(static function ($inner) use ($participatedUserId): void {
                    $inner->whereHas('tournamentTeams.team.players', static fn ($p) => $p->where('user_id', $participatedUserId))
                        ->orWhereHas('participationRequests', static fn ($r) => $r->where('user_id', $participatedUserId));
                });
            })
            ->when($registrationOpen === true, function ($q): void {
                $now = now();
                $q->where('status', TournamentStatus::Published->value)
                    ->whereHas('settings', static function ($s) use ($now): void {
                        $s->where('registration_form_enabled', true)
                            ->whereNotNull('registration_start')
                            ->whereNotNull('registration_end')
                            ->where('registration_start', '<=', $now)
                            ->where('registration_end', '>=', $now);
                    })
                    ->where(static function ($inner): void {
                        $inner->where('max_teams', '<=', 0)
                            ->orWhereRaw('(SELECT COUNT(*) FROM tournament_teams WHERE tournament_teams.tournament_id = tournaments.id) < tournaments.max_teams');
                    });
            })
            ->orderByRaw("CASE status WHEN 'live' THEN 1 WHEN 'published' THEN 2 WHEN 'completed' THEN 3 ELSE 4 END")
            ->orderByRaw('CASE WHEN start_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('start_date')
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * @param  array<string>  $allowedStatuses
     */
    public function paginatePublicShowcase(
        int $perPage,
        array $allowedStatuses,
        ?string $status = null,
        ?string $search = null,
        ?int $gameId = null,
    ): LengthAwarePaginator {
        return Tournament::with(['game', 'settings', 'creator.organization.links'])
            ->withCount(['tournamentTeams', 'stages'])
            ->whereIn('status', $allowedStatuses)
            ->when(
                $status !== null && in_array($status, $allowedStatuses, true),
                fn ($q) => $q->where('status', $status),
            )
            ->when($gameId !== null, fn ($q) => $q->where('game_id', $gameId))
            ->when($search !== null, function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhereHas('creator.organization', fn ($org) => $org->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByRaw("CASE status WHEN 'live' THEN 1 WHEN 'published' THEN 2 WHEN 'completed' THEN 3 ELSE 4 END")
            ->orderBy('start_date')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string>  $allowedStatuses
     * @return Collection<int, Tournament>
     */
    public function getRecentPublicShowcase(array $allowedStatuses, int $limit): Collection
    {
        return Tournament::with(['game', 'settings', 'creator.organization.links'])
            ->withCount(['tournamentTeams', 'stages'])
            ->whereIn('status', $allowedStatuses)
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  array<string>  $allowedStatuses
     * @return array<string, int>
     */
    public function countPublicByStatus(array $allowedStatuses): array
    {
        $rows = Tournament::query()
            ->whereIn('status', $allowedStatuses)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->toBase()
            ->pluck('aggregate', 'status');

        $counts = [];
        $total = 0;

        foreach ($allowedStatuses as $status) {
            $count = (int) ($rows[$status] ?? 0);
            $counts[$status] = $count;
            $total += $count;
        }

        $counts['all'] = $total;

        return $counts;
    }

    /**
     * @return array<int|string, mixed>
     */
    private function publicShowcaseRelations(): array
    {
        return [
            'game',
            'settings',
            'creator.organization.links',
            'tournamentTeams' => fn ($q) => $q->orderBy('seed')->orderBy('id')->with([
                'team.players' => fn ($p) => $p->orderBy('id'),
            ]),
            'stages' => fn ($q) => $q->orderBy('order')->with([
                'qualificationRulesFrom.toStage:id,name',
                'rounds' => fn ($r) => $r->orderBy('round_number')->with([
                    'groups' => fn ($g) => $g->orderBy('display_order')->with([
                        'teams:id,name,short_name',
                        'matches' => fn ($m) => $m->orderBy('match_number')->with(['results.team']),
                        'pointSystems.rules' => fn ($pr) => $pr->orderBy('placement'),
                    ]),
                ]),
            ]),
        ];
    }

    /**
     * @param  array<string>  $allowedStatuses
     */
    public function findPublicShowcaseBySlug(string $slug, array $allowedStatuses): Tournament
    {
        return Tournament::query()
            ->with($this->publicShowcaseRelations())
            ->withCount(['tournamentTeams', 'stages'])
            ->where('slug', $slug)
            ->whereIn('status', $allowedStatuses)
            ->firstOrFail();
    }

    /**
     * @param  array<string>  $allowedStatuses
     */
    public function findPublicShowcaseById(int $id, array $allowedStatuses): Tournament
    {
        return Tournament::query()
            ->with($this->publicShowcaseRelations())
            ->withCount(['tournamentTeams', 'stages'])
            ->whereKey($id)
            ->whereIn('status', $allowedStatuses)
            ->firstOrFail();
    }

    /**
     * @param  array<string>  $allowedStatuses
     */
    public function findPublicStageDetails(string $slug, int $stageId, array $allowedStatuses): Stage
    {
        return Stage::query()
            ->where('id', $stageId)
            ->whereHas('tournament', fn ($q) => $q
                ->where('slug', $slug)
                ->whereIn('status', $allowedStatuses))
            ->with([
                'qualificationRulesFrom.toStage:id,name',
                'rounds' => fn ($r) => $r->orderBy('round_number')->with([
                    'groups' => fn ($g) => $g->orderBy('display_order')->with([
                        'teams:id,name,short_name',
                        'matches' => fn ($m) => $m->orderBy('match_number')->with(['results.team']),
                    ]),
                ]),
            ])
            ->firstOrFail();
    }

    public function paginateParticipated(int $userId, int $perPage, ?string $status = null): LengthAwarePaginator
    {
        return Tournament::with(['game', 'settings'])
            ->whereHas('tournamentTeams.team.players', fn ($q) => $q->where('user_id', $userId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate($perPage);
    }

    public function update(Tournament $tournament, UpdateTournamentDTO $dto): Tournament
    {
        return \DB::transaction(function () use ($tournament, $dto): Tournament {
            $tournamentData = array_filter([
                'game_id' => $dto->gameId,
                'name' => $dto->name,
                'description' => $dto->description,
                'mode' => $dto->mode,
                'tournament_type' => $dto->tournamentType,
                'status' => $dto->status,
                'max_teams' => $dto->maxTeams,
                'max_players_per_team' => $dto->maxPlayersPerTeam,
                'start_date' => $dto->startDate,
                'end_date' => $dto->endDate,
            ], fn ($v) => $v !== null);

            if ($dto->hasWhatsappNumber) {
                $tournamentData['whatsapp_number'] = $dto->whatsappNumber;
            }

            $tournament->update($tournamentData);

            $settingsData = array_filter([
                'check_in_enabled' => $dto->checkInEnabled,
                'allow_substitute' => $dto->allowSubstitute,
                'auto_qualify' => $dto->autoQualify,
                'leaderboard_type' => $dto->leaderboardType,
                'rules' => $dto->rules,
            ], fn ($v) => $v !== null);

            $settingsData['registration_start'] = $dto->registrationStart;
            $settingsData['registration_end'] = $dto->registrationEnd;

            $tournament->settings()->update($settingsData);

            return $tournament->refresh()->load('settings', 'game');
        });
    }

    public function updateStatus(Tournament $tournament, TournamentStatus $status): Tournament
    {
        $tournament->update(['status' => $status->value]);

        return $tournament->refresh()->load('settings', 'game');
    }

    public function countByUser(int $userId, ?array $statuses = null): int
    {
        return Tournament::where('created_by', $userId)
            ->when($statuses !== null, fn ($q) => $q->whereIn('status', $statuses))
            ->count();
    }

    public function countByUserGroupedByStatus(int $userId): array
    {
        $counts = Tournament::where('created_by', $userId)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->toBase()
            ->pluck('aggregate', 'status');

        return [
            TournamentStatus::Draft->value => (int) ($counts[TournamentStatus::Draft->value] ?? 0),
            TournamentStatus::Published->value => (int) ($counts[TournamentStatus::Published->value] ?? 0),
            TournamentStatus::Live->value => (int) ($counts[TournamentStatus::Live->value] ?? 0),
            TournamentStatus::Completed->value => (int) ($counts[TournamentStatus::Completed->value] ?? 0),
        ];
    }

    public function getByUserWithRegistrationMeta(int $userId): Collection
    {
        return Tournament::with('settings')
            ->withCount('tournamentTeams')
            ->where('created_by', $userId)
            ->latest()
            ->get();
    }

    public function adminDatatableQuery(?string $status = null, ?int $gameId = null): Builder
    {
        return Tournament::query()
            ->select('tournaments.*')
            ->with(['game:id,name', 'creator:id,name,email', 'creator.organization:id,user_id,name'])
            ->withCount(['tournamentTeams', 'stages'])
            ->when($status !== null && $status !== '', fn (Builder $q) => $q->where('tournaments.status', $status))
            ->when($gameId !== null, fn (Builder $q) => $q->where('tournaments.game_id', $gameId));
    }

    public function countAllGroupedByStatus(): array
    {
        $counts = Tournament::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->toBase()
            ->pluck('aggregate', 'status');

        $draft = (int) ($counts[TournamentStatus::Draft->value] ?? 0);
        $published = (int) ($counts[TournamentStatus::Published->value] ?? 0);
        $live = (int) ($counts[TournamentStatus::Live->value] ?? 0);
        $completed = (int) ($counts[TournamentStatus::Completed->value] ?? 0);

        return [
            'all' => $draft + $published + $live + $completed,
            TournamentStatus::Draft->value => $draft,
            TournamentStatus::Published->value => $published,
            TournamentStatus::Live->value => $live,
            TournamentStatus::Completed->value => $completed,
        ];
    }

    public function getPublicForSitemap(array $allowedStatuses): Collection
    {
        return Tournament::query()
            ->select(['id', 'slug', 'status', 'updated_at'])
            ->whereIn('status', $allowedStatuses)
            ->orderByDesc('updated_at')
            ->get();
    }

    public function delete(Tournament $tournament): void
    {
        DB::transaction(static function () use ($tournament): void {
            $teamIds = $tournament->tournamentTeams()
                ->pluck('team_id')
                ->merge(
                    $tournament->participationRequests()
                        ->whereNotNull('approved_team_id')
                        ->pluck('approved_team_id')
                )
                ->map(static fn ($id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            $tournament->notifications()->delete();
            $tournament->delete();

            if ($teamIds !== []) {
                Team::query()
                    ->whereIn('id', $teamIds)
                    ->whereDoesntHave('tournamentTeams')
                    ->delete();
            }
        });
    }
}
