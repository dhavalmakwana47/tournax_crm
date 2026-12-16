<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AwardType;
use App\Enums\PlayerRole;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Models\Award;
use App\Models\Game;
use App\Models\Player;
use App\Models\PlayerGameProfile;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentLeaderboard;
use App\Models\User;
use App\Repositories\Contracts\PlayerStatsRepositoryInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Tests\TestCase;

class PublicPlayerResumeTest extends TestCase
{
    public function test_unknown_username_returns_404(): void
    {
        $repo = Mockery::mock(PlayerStatsRepositoryInterface::class);
        $repo->shouldReceive('findPublicPlayerByUsername')
            ->once()
            ->with('nonexistent_player_xyz')
            ->andReturn(null);
        $this->app->instance(PlayerStatsRepositoryInterface::class, $repo);

        $this->get('/players/nonexistent_player_xyz')->assertNotFound();
    }

    public function test_public_player_resume_renders_stats_awards_game_profiles_and_seo_without_leaking_secrets(): void
    {
        $user = new User([
            'name'           => 'Aarav Mehta',
            'username'       => 'aarav_igl',
            'email'          => 'private-aarav@example.com',
            'gemini_api_key' => 'AIzaSyPrivateSecretKey9999',
        ]);
        $user->id = 42;

        $team = new Team(['name' => 'Team Apex', 'short_name' => 'APX']);
        $team->id = 10;

        $slot = new Player([
            'team_id'  => 10,
            'user_id'  => 42,
            'name'     => 'ApexAarav',
            'game_uid' => '5123456789',
            'role'     => PlayerRole::IGL,
        ]);
        $slot->id = 101;
        $slot->setRelation('team', $team);

        $bgmi = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $bgmi->id = 1;

        $gameProfile = new PlayerGameProfile([
            'user_id'        => 42,
            'game_id'        => 1,
            'in_game_name'   => 'ApexAarav',
            'game_uid'       => '5123456789',
            'preferred_role' => PlayerRole::IGL,
        ]);
        $gameProfile->id = 7;
        $gameProfile->setRelation('game', $bgmi);

        $tournament = new Tournament([
            'name'   => 'BGMI Masters Series',
            'slug'   => 'bgmi-masters-series',
            'status' => TournamentStatus::Completed,
            'mode'   => TournamentMode::Squad,
        ]);
        $tournament->id = 55;
        $tournament->setRelation('game', $bgmi);

        $standing = new TournamentLeaderboard([
            'tournament_id'    => 55,
            'team_id'          => 10,
            'matches'          => 12,
            'wins'             => 3,
            'kills'            => 58,
            'placement_points' => 42,
            'points'           => 100,
            'rank'             => 1,
        ]);
        $standing->setRelation('tournament', $tournament);
        $standing->setRelation('team', $team);

        $award = new Award([
            'tournament_id' => 55,
            'team_id'       => 10,
            'player_id'     => 101,
            'award_type'    => AwardType::MVP,
            'value'         => 'INR 10,000',
        ]);
        $award->id = 301;
        $award->setRelation('tournament', $tournament);
        $award->setRelation('team', $team);
        $award->setRelation('player', $slot);

        $repo = Mockery::mock(PlayerStatsRepositoryInterface::class);
        $repo->shouldReceive('findPublicPlayerByUsername')
            ->once()
            ->with('aarav_igl')
            ->andReturn($user);
        $repo->shouldReceive('getPlayerSlotsForUser')
            ->twice()
            ->with(42)
            ->andReturn(new EloquentCollection([$slot]));
        $repo->shouldReceive('getCareerTelemetry')
            ->once()
            ->with([101], [10])
            ->andReturn([
                'total_matches'          => 18,
                'total_kills'            => 52,
                'total_damage'           => 6840,
                'total_assists'          => 19,
                'total_headshots'        => 14,
                'chicken_dinners'        => 4,
                'avg_placement'          => 2.6,
                'mvp_count'              => 2,
                'best_tournament_finish' => 1,
            ]);
        $repo->shouldReceive('paginateTournamentBreakdown')
            ->once()
            ->with([10], 1, 10)
            ->andReturn(new \Illuminate\Pagination\LengthAwarePaginator([$standing], 1, 10, 1));
        $repo->shouldReceive('paginatePlayerMatchHistory')
            ->once()
            ->with([101], 1, 10)
            ->andReturn(new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10, 1));
        $repo->shouldReceive('paginateAwardsForUser')
            ->once()
            ->with([101], [10], 1, 10)
            ->andReturn(new \Illuminate\Pagination\LengthAwarePaginator([$award], 1, 10, 1));
        $repo->shouldReceive('getGameProfilesForUser')
            ->once()
            ->with(42)
            ->andReturn(new EloquentCollection([$gameProfile]));
        $repo->shouldReceive('getActiveGames')
            ->once()
            ->andReturn(new EloquentCollection([$bgmi]));

        $this->app->instance(PlayerStatsRepositoryInterface::class, $repo);

        $response = $this->get('/players/aarav_igl');

        $response->assertOk()
            ->assertSee('ApexAarav (@aarav_igl) — BGMI Player Resume &amp; Stats | TournaX', false)
            ->assertSee('<meta property="og:type" content="profile"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"Person"', false)
            ->assertDontSee('private-aarav@example.com')
            ->assertDontSee('AIzaSyPrivateSecretKey9999')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Players/Show')
                ->where('resume.player.username', 'aarav_igl')
                ->where('resume.player.primaryIgn', 'ApexAarav')
                ->where('resume.player.verifiedGamesCount', 1)
                ->where('resume.player.awardsCount', 1)
                ->where('resume.telemetry.totalKills', 52)
                ->where('resume.telemetry.chickenDinners', 4)
                ->where('resume.telemetry.bestTournamentFinish', 1)
                ->where('resume.awards.0.label', 'Tournament MVP')
                ->where('resume.gameProfiles.0.game_uid', '5123456789')
                ->where('resume.tournamentBreakdown.0.rank', 1)
                ->where('resume.squads.0.name', 'Team Apex')
            );
    }
}

