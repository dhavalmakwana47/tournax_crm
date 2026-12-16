<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Enums\MatchStatus;
use App\Enums\MatchSubmissionStatus;
use App\Enums\MatchSubmissionType;
use App\Enums\PlayerRole;
use App\Enums\RoleEnum;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Enums\TournamentTeamStatus;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\GroupLeaderboard;
use App\Models\MatchResult;
use App\Models\MatchResultSubmission;
use App\Models\Player;
use App\Models\PlayerResult;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentSetting;
use App\Models\TournamentTeam;
use App\Models\User;
use App\Repositories\Contracts\PlayerCheckInRepositoryInterface;
use App\Repositories\Contracts\PlayerMatchesRepositoryInterface;
use App\Services\Tournament\MatchResultSubmissionService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class PlayerMatchesApiTest extends TestCase
{
    private function fakePlayer(int $id = 18): User
    {
        $user = new class extends User
        {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Player->value, (array) $roles, true)
                    || $roles === RoleEnum::Player->value;
            }

            public function hasAnyRole(...$roles): bool
            {
                $flat = collect($roles)->flatten()->all();

                return in_array(RoleEnum::Player->value, $flat, true);
            }

            public function getRoleNames(): Collection
            {
                return collect([RoleEnum::Player->value]);
            }
        };

        $user->id = $id;
        $user->name = 'Rohan';
        $user->email = 'rohan@tournax.test';
        $user->setRelation('roles', new EloquentCollection);

        return $user;
    }

    public function test_guests_cannot_access_match_apis(): void
    {
        $this->postJson('/api/v1/player/matches')->assertUnauthorized();
        $this->postJson('/api/v1/player/matches/show', ['match_id' => 1])->assertUnauthorized();
        $this->postJson('/api/v1/player/matches/submissions', [])->assertUnauthorized();
        $this->postJson('/api/v1/player/tournaments/check-in', [])->assertUnauthorized();
    }

    public function test_player_can_list_and_show_match_center(): void
    {
        $player = $this->fakePlayer();
        Sanctum::actingAs($player);

        $game = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $game->id = 1;

        $tournament = new Tournament([
            'game_id' => 1,
            'name' => 'BGMI Masters League',
            'slug' => 'bgmi-masters-league',
            'status' => TournamentStatus::Live,
            'mode' => TournamentMode::Squad,
        ]);
        $tournament->id = 60;
        $tournament->setRelation('game', $game);
        $tournament->setRelation('settings', null);

        $stage = new Stage(['tournament_id' => 60, 'name' => 'Playoffs']);
        $stage->id = 61;
        $stage->setRelation('tournament', $tournament);

        $round = new Round(['stage_id' => 61, 'name' => 'Semifinals']);
        $round->id = 62;
        $round->setRelation('stage', $stage);

        $group = new Group(['round_id' => 62, 'name' => 'Lobby Group B']);
        $group->id = 63;
        $group->setRelation('round', $round);

        $teamLive = new Team(['name' => 'Apex Squad', 'short_name' => 'APX']);
        $teamLive->id = 25;
        $teamLive->setRelation('pivot', (object) ['slot' => 12, 'lane' => 'East']);

        $liveMatch = new GameMatch([
            'group_id' => 63,
            'match_number' => 2,
            'name' => 'Match 2',
            'map' => 'Miramar',
            'status' => MatchStatus::Live,
            'scheduled_at' => Carbon::now()->subMinutes(10),
        ]);
        $liveMatch->id = 701;
        $liveMatch->teams_count = 16;
        $liveMatch->setRelation('group', $group);
        $liveMatch->setRelation('teams', new EloquentCollection([$teamLive]));
        $liveMatch->setRelation('results', new EloquentCollection);
        $liveMatch->setRelation('playerResults', new EloquentCollection);
        $liveMatch->setRelation('submissions', new EloquentCollection);

        $teamDone = clone $teamLive;
        $teamDone->setRelation('pivot', (object) ['slot' => 4, 'lane' => null]);

        $completedResult = new MatchResult([
            'match_id' => 700,
            'team_id' => 25,
            'rank' => 1,
            'placement_points' => 10,
            'kill_points' => 11,
            'bonus_points' => 0,
            'penalty_points' => 0,
            'total_points' => 21,
            'kills' => 11,
        ]);

        $rohanPlayer = new Player([
            'team_id' => 25,
            'user_id' => 18,
            'name' => 'RohanOP',
            'game_uid' => '5111222333',
            'role' => PlayerRole::IGL,
        ]);
        $rohanPlayer->id = 301;

        $playerResult = new PlayerResult([
            'match_id' => 700,
            'team_id' => 25,
            'player_id' => 301,
            'kills' => 6,
            'assists' => 2,
            'damage' => 845,
            'headshots' => 3,
            'revives' => 1,
        ]);
        $playerResult->id = 901;
        $playerResult->setRelation('player', $rohanPlayer);

        $completedMatch = new GameMatch([
            'group_id' => 63,
            'match_number' => 1,
            'name' => 'Match 1',
            'map' => 'Erangel',
            'status' => MatchStatus::Completed,
            'scheduled_at' => Carbon::now()->subHours(2),
        ]);
        $completedMatch->id = 700;
        $completedMatch->teams_count = 16;
        $completedMatch->setRelation('group', $group);
        $completedMatch->setRelation('teams', new EloquentCollection([$teamDone]));
        $completedMatch->setRelation('results', new EloquentCollection([$completedResult]));
        $completedMatch->setRelation('playerResults', new EloquentCollection([$playerResult]));
        $completedMatch->setRelation('submissions', new EloquentCollection);

        $standing = new GroupLeaderboard([
            'group_id' => 63,
            'team_id' => 25,
            'matches' => 1,
            'wins' => 1,
            'kills' => 11,
            'points' => 21,
            'rank' => 1,
        ]);

        $repo = Mockery::mock(PlayerMatchesRepositoryInterface::class);
        $repo->shouldReceive('getTeamIdsForUser')->with(18)->andReturn([25]);
        $repo->shouldReceive('countMatchesByStatusForTeams')
            ->andReturn(['live' => 1, 'upcoming' => 0, 'completed' => 1, 'total' => 2]);
        $repo->shouldReceive('getGameOptionsForTeams')->with([25])->andReturn([]);
        $repo->shouldReceive('paginateMatchesForTeams')
            ->andReturnUsing(function (
                array $teamIds,
                string $status = 'all',
                string $search = '',
                int $page = 1,
                int $perPage = 10,
                ?int $focusedMatchId = null,
                string $type = 'all',
                ?int $gameId = null,
                string $action = 'all',
            ) use ($liveMatch, $completedMatch) {
                $items = collect([$liveMatch, $completedMatch]);

                if ($focusedMatchId !== null && $focusedMatchId > 0) {
                    $items = $items->where('id', $focusedMatchId)->values();
                } elseif ($status === 'live') {
                    $items = $items->where('status', MatchStatus::Live)->values();
                } elseif ($status === 'completed') {
                    $items = $items->where('status', MatchStatus::Completed)->values();
                } elseif ($status === 'upcoming') {
                    $items = $items->where('status', MatchStatus::Scheduled)->values();
                }

                return new \Illuminate\Pagination\LengthAwarePaginator(
                    $items->all(),
                    $items->count(),
                    $perPage,
                    $page,
                );
            });
        $repo->shouldReceive('getGroupStandingsForTeams')
            ->andReturnUsing(fn (array $groupIds, array $teamIds): EloquentCollection => $groupIds === []
                ? new EloquentCollection
                : new EloquentCollection([$standing]));
        $repo->shouldReceive('getTournamentEntriesForTeams')
            ->andReturnUsing(fn (array $tournamentIds, array $teamIds): EloquentCollection => $tournamentIds === []
                ? new EloquentCollection
                : new EloquentCollection);
        $this->app->instance(PlayerMatchesRepositoryInterface::class, $repo);

        $list = $this->postJson('/api/v1/player/matches', [
            'status' => 'all',
        ]);

        $list->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.live_count', 1)
            ->assertJsonPath('data.summary.completed_count', 1)
            ->assertJsonPath('data.filter', 'all')
            ->assertJsonPath('data.pagination.total', 2)
            ->assertJsonPath('data.live_matches.0.hierarchy.stage', 'Playoffs')
            ->assertJsonPath('data.live_matches.0.team.slot', 12)
            ->assertJsonPath('data.live_matches.0.tournament.slug', 'bgmi-masters-league')
            ->assertJsonPath('data.completed_matches.0.scorecard.placement', 1)
            ->assertJsonPath('data.completed_matches.0.scorecard.total_points', 21)
            ->assertJsonPath('data.completed_matches.0.scorecard.players.0.name', 'RohanOP')
            ->assertJsonPath('data.completed_matches.0.group_standing.rank', 1);

        $this->postJson('/api/v1/player/matches', [
            'status' => 'all',
            'match_id' => 701,
        ])
            ->assertOk()
            ->assertJsonPath('data.focused_match_id', 701)
            ->assertJsonPath('data.focused_match.is_live', true)
            ->assertJsonPath('data.matches.0.id', 701)
            ->assertJsonCount(1, 'data.matches');

        $this->postJson('/api/v1/player/matches', ['status' => 'live'])
            ->assertOk()
            ->assertJsonPath('data.matches.0.id', 701)
            ->assertJsonCount(1, 'data.matches');

        $this->postJson('/api/v1/player/matches/show', ['match_id' => 700])
            ->assertOk()
            ->assertJsonPath('data.id', 700)
            ->assertJsonPath('data.is_completed', true)
            ->assertJsonPath('data.scorecard.players.0.kills', 6);

        $this->postJson('/api/v1/player/matches/show', ['match_id' => 999])
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_player_can_submit_match_proof(): void
    {
        $player = $this->fakePlayer(55);
        Sanctum::actingAs($player);

        $submission = new MatchResultSubmission([
            'match_id' => 10,
            'team_id' => 20,
            'submitted_by' => 55,
            'type' => MatchSubmissionType::Proof,
            'status' => MatchSubmissionStatus::Pending,
            'claimed_rank' => 2,
            'claimed_kills' => 8,
            'image_paths' => ['match-proofs/10/shot.png'],
        ]);
        $submission->id = 88;

        $service = Mockery::mock(MatchResultSubmissionService::class);
        $service->shouldReceive('submitProof')->once()->andReturn($submission);
        $this->app->instance(MatchResultSubmissionService::class, $service);

        $this->postJson('/api/v1/player/matches/submissions', [
            'match_id' => 10,
            'team_id' => 20,
            'type' => 'proof',
            'claimed_rank' => 2,
            'claimed_kills' => 8,
            'images' => [UploadedFile::fake()->image('board.png')->size(200)],
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', 88)
            ->assertJsonPath('data.type', 'proof')
            ->assertJsonPath('data.status', 'pending');
    }

    public function test_player_can_check_in_for_match_room(): void
    {
        $player = $this->fakePlayer(55);
        Sanctum::actingAs($player);

        $tournament = new Tournament(['status' => TournamentStatus::Published]);
        $tournament->id = 60;
        $tournament->setRelation('settings', new TournamentSetting(['check_in_enabled' => true]));

        $team = new Team(['name' => 'Apex Squad', 'short_name' => 'APX']);
        $team->id = 20;

        $entry = new TournamentTeam([
            'tournament_id' => 60,
            'team_id' => 20,
            'status' => TournamentTeamStatus::Approved,
        ]);
        $entry->id = 501;
        $entry->setRelation('team', $team);

        $checked = new TournamentTeam([
            'tournament_id' => 60,
            'team_id' => 20,
            'status' => TournamentTeamStatus::CheckedIn,
        ]);
        $checked->id = 501;
        $checked->setRelation('team', $team);

        $repo = Mockery::mock(PlayerCheckInRepositoryInterface::class);
        $repo->shouldReceive('findTournamentWithSettingsOrFail')->once()->with(60)->andReturn($tournament);
        $repo->shouldReceive('userCanManageTeamCheckIn')->once()->with(55, 20, 60)->andReturn(true);
        $repo->shouldReceive('findEntryOrFail')->once()->with(60, 20)->andReturn($entry);
        $repo->shouldReceive('markCheckedIn')->once()->with($entry)->andReturn($checked);
        $this->app->instance(PlayerCheckInRepositoryInterface::class, $repo);

        $this->postJson('/api/v1/player/tournaments/check-in', [
            'tournament_id' => 60,
            'team_id' => 20,
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', TournamentTeamStatus::CheckedIn->value)
            ->assertJsonPath('data.team.name', 'Apex Squad');
    }
}
