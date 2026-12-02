<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\BlogPostStatus;
use App\Enums\ContactStatus;
use App\Enums\LoginLogStatus;
use App\Enums\MatchStatus;
use App\Enums\ParticipationRequestStatusEnum;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Enums\TournamentType;
use App\Models\BlogPost;
use App\Models\ContactSubmission;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\Organization;
use App\Models\Player;
use App\Models\SubscriptionPlan;
use App\Models\Team;
use App\Models\Template;
use App\Models\Tournament;
use App\Models\TournamentParticipationRequest;
use App\Models\TournamentTeam;
use App\Models\User;
use App\Models\UserLoginLog;
use App\Models\UserSubscription;
use App\Repositories\Contracts\AdminDashboardRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminDashboardRepository implements AdminDashboardRepositoryInterface
{
    public function getUserMetrics(): array
    {
        $now = now();
        $dayAgo = $now->copy()->subDay();
        $weekAgo = $now->copy()->subDays(7);
        $monthAgo = $now->copy()->subDays(30);

        $aggregate = User::query()
            ->selectRaw('
                COUNT(*) as total_users,
                SUM(CASE WHEN email_verified_at IS NOT NULL THEN 1 ELSE 0 END) as verified_users,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as blocked_users,
                SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as new_7d,
                SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as new_30d,
                SUM(CASE WHEN (last_activity_date >= ? OR web_last_activity_date >= ?) THEN 1 ELSE 0 END) as active_24h,
                SUM(CASE WHEN (last_activity_date >= ? OR web_last_activity_date >= ?) THEN 1 ELSE 0 END) as active_7d
            ', [
                User::STATUS_BLOCKED,
                $weekAgo,
                $monthAgo,
                $dayAgo,
                $dayAgo,
                $weekAgo,
                $weekAgo,
            ])
            ->toBase()
            ->first();

        $roleCounts = Role::query()
            ->withCount('users')
            ->orderByDesc('users_count')
            ->get()
            ->mapWithKeys(static fn (Role $role): array => [$role->name => (int) $role->users_count])
            ->all();

        return [
            'total'              => (int) ($aggregate->total_users ?? 0),
            'verified'           => (int) ($aggregate->verified_users ?? 0),
            'blocked'            => (int) ($aggregate->blocked_users ?? 0),
            'new7d'              => (int) ($aggregate->new_7d ?? 0),
            'new30d'             => (int) ($aggregate->new_30d ?? 0),
            'active24h'          => (int) ($aggregate->active_24h ?? 0),
            'active7d'           => (int) ($aggregate->active_7d ?? 0),
            'organizationsCount' => Organization::query()->count(),
            'byRole'             => $roleCounts,
        ];
    }

    public function getDailyUserSignups(int $days): array
    {
        return $this->aggregateDailyCounts('users', 'created_at', $days);
    }

    public function getDailyTournamentCreations(int $days): array
    {
        return $this->aggregateDailyCounts('tournaments', 'created_at', $days);
    }

    public function getDailyParticipationRequests(int $days): array
    {
        return $this->aggregateDailyCounts('tournament_participation_requests', 'created_at', $days);
    }

    public function getTournamentAndMatchMetrics(): array
    {
        $statusCounts = $this->groupedEnumCounts(
            Tournament::query(),
            'status',
            array_map(static fn (TournamentStatus $s): string => $s->value, TournamentStatus::cases()),
        );

        $modeCounts = $this->groupedEnumCounts(
            Tournament::query(),
            'mode',
            array_map(static fn (TournamentMode $m): string => $m->value, TournamentMode::cases()),
        );

        $typeCounts = $this->groupedEnumCounts(
            Tournament::query(),
            'tournament_type',
            array_map(static fn (TournamentType $t): string => $t->value, TournamentType::cases()),
        );

        $matchCounts = $this->groupedEnumCounts(
            GameMatch::query(),
            'status',
            array_map(static fn (MatchStatus $s): string => $s->value, MatchStatus::cases()),
        );

        $requestCounts = $this->groupedEnumCounts(
            TournamentParticipationRequest::query(),
            'status',
            array_map(static fn (ParticipationRequestStatusEnum $s): string => $s->value, ParticipationRequestStatusEnum::cases()),
        );

        $gamesDistribution = Game::query()
            ->withCount('tournaments')
            ->orderByDesc('tournaments_count')
            ->orderBy('name')
            ->limit(6)
            ->get(['id', 'name', 'is_active'])
            ->map(static fn (Game $game): array => [
                'id'               => $game->id,
                'name'             => $game->name,
                'isActive'         => (bool) $game->is_active,
                'tournamentsCount' => (int) $game->tournaments_count,
            ])
            ->values()
            ->all();

        $recentTournaments = Tournament::query()
            ->with([
                'game:id,name',
                'creator:id,name',
                'creator.organization:user_id,name',
            ])
            ->withCount([
                'tournamentTeams',
                'participationRequests as pending_requests_count' => fn ($q) => $q->where(
                    'status',
                    ParticipationRequestStatusEnum::Pending->value,
                ),
            ])
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(static fn (Tournament $tournament): array => [
                'id'                   => $tournament->id,
                'name'                 => $tournament->name,
                'slug'                 => $tournament->slug,
                'gameName'             => $tournament->game?->name ?? 'General',
                'organizerName'        => $tournament->creator?->organization?->name ?? $tournament->creator?->name ?? 'Organizer',
                'status'               => $tournament->status instanceof TournamentStatus ? $tournament->status->value : (string) $tournament->status,
                'mode'                 => $tournament->mode instanceof TournamentMode ? $tournament->mode->value : (string) $tournament->mode,
                'joinedTeams'          => (int) ($tournament->tournament_teams_count ?? 0),
                'maxTeams'             => (int) $tournament->max_teams,
                'pendingRequestsCount' => (int) ($tournament->pending_requests_count ?? 0),
                'createdAt'            => $tournament->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            'totalTournaments'      => array_sum($statusCounts),
            'byStatus'              => $statusCounts,
            'byMode'                => $modeCounts,
            'byType'                => $typeCounts,
            'totalTeams'            => Team::query()->count(),
            'totalTournamentTeams'  => TournamentTeam::query()->count(),
            'totalPlayers'          => Player::query()->count(),
            'matches'               => array_merge(['total' => array_sum($matchCounts)], $matchCounts),
            'participationRequests' => array_merge(['total' => array_sum($requestCounts)], $requestCounts),
            'gamesDistribution'     => $gamesDistribution,
            'recentTournaments'     => $recentTournaments,
        ];
    }

    public function getEditorialAndSupportMetrics(): array
    {
        $blogTotals = BlogPost::query()
            ->selectRaw("
                COUNT(*) as total_posts,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as published_posts,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as draft_posts,
                COALESCE(SUM(views_count), 0) as total_views
            ", [BlogPostStatus::Published->value, BlogPostStatus::Draft->value])
            ->toBase()
            ->first();

        $topPosts = BlogPost::query()
            ->with('category:id,name')
            ->orderByDesc('views_count')
            ->limit(5)
            ->get(['id', 'blog_category_id', 'title', 'slug', 'status', 'views_count', 'post_type'])
            ->map(static fn (BlogPost $post): array => [
                'id'        => $post->id,
                'title'     => $post->title,
                'slug'      => $post->slug,
                'category'  => $post->category?->name ?? 'Uncategorized',
                'status'    => $post->status instanceof BlogPostStatus ? $post->status->value : (string) $post->status,
                'views'     => (int) $post->views_count,
                'postType'  => $post->post_type?->shortLabel() ?? 'News',
            ])
            ->values()
            ->all();

        $supportCounts = $this->groupedEnumCounts(
            ContactSubmission::query(),
            'status',
            array_map(static fn (ContactStatus $s): string => $s->value, ContactStatus::cases()),
        );

        $pendingTickets = ContactSubmission::query()
            ->where('status', ContactStatus::Pending->value)
            ->latest('id')
            ->limit(4)
            ->get(['id', 'name', 'email', 'subject', 'created_at'])
            ->map(static fn (ContactSubmission $ticket): array => [
                'id'        => $ticket->id,
                'name'      => $ticket->name,
                'email'     => $ticket->email,
                'subject'   => $ticket->subject,
                'createdAt' => $ticket->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            'blog' => [
                'total'      => (int) ($blogTotals->total_posts ?? 0),
                'published'  => (int) ($blogTotals->published_posts ?? 0),
                'draft'      => (int) ($blogTotals->draft_posts ?? 0),
                'totalViews' => (int) ($blogTotals->total_views ?? 0),
                'topPosts'   => $topPosts,
            ],
            'support' => array_merge(
                ['total' => array_sum($supportCounts)],
                $supportCounts,
                ['recentPending' => $pendingTickets],
            ),
            'catalog' => [
                'totalGames'          => Game::query()->count(),
                'activeGames'         => Game::query()->where('is_active', true)->count(),
                'templatesCount'      => Template::query()->count(),
                'plansCount'          => SubscriptionPlan::query()->count(),
                'activeSubscriptions' => UserSubscription::query()->where('status', 'active')->count(),
            ],
        ];
    }

    public function getSystemTelemetry(): array
    {
        $dayAgo = now()->subDay();
        $weekAgo = now()->subDays(7);

        return [
            'rolesCount'       => Role::query()->count(),
            'permissionsCount' => Permission::query()->count(),
            'pendingJobs'      => DB::table('jobs')->count(),
            'failedJobsTotal'  => DB::table('failed_jobs')->count(),
            'failedJobs24h'    => DB::table('failed_jobs')->where('failed_at', '>=', $dayAgo)->count(),
            'appErrors7d'      => DB::table('app_error_logs')->where('created_at', '>=', $weekAgo)->count(),
            'failedLogins24h'  => UserLoginLog::query()
                ->whereIn('status', [LoginLogStatus::Failed->value, LoginLogStatus::Blocked->value])
                ->where('login_at', '>=', $dayAgo)
                ->count(),
        ];
    }

    public function getRolesWithPermissionCounts(): Collection
    {
        return Role::query()
            ->withCount(['permissions', 'users'])
            ->orderByDesc('users_count')
            ->get();
    }

    /**
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param array<int, string> $keys
     * @return array<string, int>
     */
    private function groupedEnumCounts($query, string $column, array $keys): array
    {
        $rows = $query->selectRaw("{$column} as group_key, COUNT(*) as aggregate")
            ->groupBy($column)
            ->toBase()
            ->pluck('aggregate', 'group_key');

        $result = [];
        foreach ($keys as $key) {
            $result[$key] = (int) ($rows[$key] ?? 0);
        }

        return $result;
    }

    /**
     * @return array<string, int>
     */
    private function aggregateDailyCounts(string $table, string $column, int $days): array
    {
        $since = now()->subDays(max(0, $days - 1))->startOfDay();

        return DB::table($table)
            ->where($column, '>=', $since)
            ->selectRaw("DATE({$column}) as day, COUNT(*) as aggregate")
            ->groupBy(DB::raw("DATE({$column})"))
            ->pluck('aggregate', 'day')
            ->map(static fn ($count): int => (int) $count)
            ->all();
    }
}

