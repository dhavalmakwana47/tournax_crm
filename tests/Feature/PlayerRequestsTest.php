<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ParticipationRequestStatusEnum;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Models\Game;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentParticipationRequest;
use App\Models\TournamentSetting;
use App\Models\User;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\Player\PlayerParticipationRequestService;
use App\Services\TournamentRegistrationService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class PlayerRequestsTest extends TestCase
{
    public function test_guests_and_non_players_cannot_access_player_requests(): void
    {
        $this->get('/player/requests')->assertRedirect(route('portal.login'));

        $organizer = new class extends User {
            public function hasAnyRole(...$roles): bool
            {
                return false;
            }

            public function hasRole($roles, ?string $guard = null): bool
            {
                return false;
            }
        };
        $organizer->id = 88;
        $organizer->setRelation('roles', new EloquentCollection());

        $this->actingAs($organizer)->get('/player/requests')->assertForbidden();
    }

    public function test_player_requests_renders_all_submissions_with_roster_and_conditional_resubmit_url(): void
    {
        $user = new User(['name' => 'Karan', 'email' => 'karan@tournax.test']);
        $user->id = 52;
        $user->setRelation('roles', new EloquentCollection());

        $openTournament = $this->makeTournament(101, 'BGMI Pro Open', 'bgmi-pro-open', openRegistration: true);
        $closedTournament = $this->makeTournament(102, 'Closed Cup', 'closed-cup', openRegistration: false);

        $approvedTeam = new Team(['name' => 'Apex Phantoms', 'short_name' => 'APX']);
        $approvedTeam->id = 301;

        $approvedReq = new TournamentParticipationRequest([
            'tournament_id' => 101,
            'user_id' => 52,
            'reference_code' => 'TX-APPRV1',
            'team_name' => 'Apex Phantoms',
            'short_name' => 'APX',
            'captain_name' => 'Karan',
            'players' => [
                ['name' => 'KaranIGL', 'game_uid' => '511111111', 'role' => 'igl'],
                ['name' => 'NovaFrag', 'game_uid' => '522222222', 'role' => 'fragger'],
            ],
            'status' => ParticipationRequestStatusEnum::Approved,
            'approved_team_id' => 301,
        ]);
        $approvedReq->id = 1;
        $approvedReq->created_at = Carbon::now()->subDays(2);
        $approvedReq->reviewed_at = Carbon::now()->subDay();
        $approvedReq->setRelation('tournament', $openTournament);
        $approvedReq->setRelation('approvedTeam', $approvedTeam);

        $rejectedOpenReq = new TournamentParticipationRequest([
            'tournament_id' => 101,
            'user_id' => 52,
            'reference_code' => 'TX-REJOPN',
            'team_name' => 'StormX',
            'short_name' => 'STX',
            'captain_name' => 'Karan',
            'players' => [
                ['name' => 'KaranIGL', 'game_uid' => '511111111', 'role' => 'igl'],
            ],
            'status' => ParticipationRequestStatusEnum::Rejected,
            'rejection_reason' => 'Player #2 Game UID was incomplete. Please fix and resubmit.',
        ]);
        $rejectedOpenReq->id = 2;
        $rejectedOpenReq->created_at = Carbon::now()->subHours(5);
        $rejectedOpenReq->reviewed_at = Carbon::now()->subHours(2);
        $rejectedOpenReq->setRelation('tournament', $openTournament);
        $rejectedOpenReq->setRelation('approvedTeam', null);

        $rejectedClosedReq = new TournamentParticipationRequest([
            'tournament_id' => 102,
            'user_id' => 52,
            'reference_code' => 'TX-REJCLS',
            'team_name' => 'NightOwls',
            'short_name' => 'NTO',
            'captain_name' => 'Karan',
            'players' => [
                ['name' => 'KaranIGL', 'game_uid' => '511111111', 'role' => 'igl'],
            ],
            'status' => ParticipationRequestStatusEnum::Rejected,
            'rejection_reason' => 'Slots finalized.',
        ]);
        $rejectedClosedReq->id = 3;
        $rejectedClosedReq->created_at = Carbon::now()->subDays(4);
        $rejectedClosedReq->setRelation('tournament', $closedTournament);
        $rejectedClosedReq->setRelation('approvedTeam', null);

        $participationRepo = Mockery::mock(TournamentParticipationRepositoryInterface::class);
        $participationRepo->shouldReceive('getByUser')
            ->once()
            ->with(52)
            ->andReturn(new EloquentCollection([$approvedReq, $rejectedOpenReq, $rejectedClosedReq]));

        $this->app->instance(TournamentParticipationRepositoryInterface::class, $participationRepo);
        $this->app->instance(
            PlayerParticipationRequestService::class,
            new PlayerParticipationRequestService(
                $participationRepo,
                new TournamentRegistrationService(
                    Mockery::mock(TournamentRepositoryInterface::class),
                    Mockery::mock(TeamRepositoryInterface::class),
                    $participationRepo,
                ),
            ),
        );

        $response = $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->get('/player/requests?status=rejected');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Player/Requests')
                ->where('initialStatus', 'rejected')
                ->where('tracker.counts.all', 3)
                ->where('tracker.counts.pending', 0)
                ->where('tracker.counts.approved', 1)
                ->where('tracker.counts.rejected', 2)
                ->where('tracker.requests.0.referenceCode', 'TX-APPRV1')
                ->where('tracker.requests.0.statusLabel', 'Accepted & Enrolled')
                ->where('tracker.requests.0.playerCount', 2)
                ->where('tracker.requests.1.referenceCode', 'TX-REJOPN')
                ->where('tracker.requests.1.statusLabel', 'Rejected')
                ->where('tracker.requests.1.rejectionReason', 'Player #2 Game UID was incomplete. Please fix and resubmit.')
                ->where('tracker.requests.1.isRegistrationOpen', true)
                ->where('tracker.requests.1.resubmitUrl', '/tournaments/bgmi-pro-open/register')
                ->where('tracker.requests.2.referenceCode', 'TX-REJCLS')
                ->where('tracker.requests.2.isRegistrationOpen', false)
                ->where('tracker.requests.2.resubmitUrl', null)
            );
    }

    private function makeTournament(int $id, string $name, string $slug, bool $openRegistration): Tournament
    {
        $game = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $game->id = 1;

        $settings = new TournamentSetting([
            'registration_form_enabled' => $openRegistration,
            'registration_start' => Carbon::now()->subDay(),
            'registration_end' => $openRegistration ? Carbon::now()->addDays(5) : Carbon::now()->subHour(),
        ]);

        $tournament = new Tournament([
            'game_id' => 1,
            'name' => $name,
            'slug' => $slug,
            'status' => TournamentStatus::Published,
            'mode' => TournamentMode::Squad,
            'max_teams' => 24,
        ]);
        $tournament->id = $id;
        $tournament->tournament_teams_count = 10;
        $tournament->setRelation('game', $game);
        $tournament->setRelation('settings', $settings);

        return $tournament;
    }
}
