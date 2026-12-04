<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Enums\ParticipationRequestStatusEnum;
use App\Events\PlayerNotificationBroadcast;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\Notification;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentParticipationRequest;
use App\Models\TournamentSetting;
use App\Models\User;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\PlayerMatchesRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Services\Player\PlayerNotificationService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class PlayerPusherNotificationsTest extends TestCase
{
    public function test_guests_and_non_players_cannot_access_player_notifications(): void
    {
        $this->get('/player/notifications')->assertRedirect(route('portal.login'));
        $this->getJson('/player/notifications/feed')->assertUnauthorized();
        $this->patchJson('/player/notifications/1/read')->assertUnauthorized();
        $this->postJson('/player/notifications/read-all')->assertUnauthorized();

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
        $organizer->id = 44;
        $organizer->setRelation('roles', new EloquentCollection());

        $this->actingAs($organizer)->get('/player/notifications')->assertForbidden();
        $this->actingAs($organizer)->getJson('/player/notifications/feed')->assertForbidden();
        $this->actingAs($organizer)->postJson('/player/notifications/read-all')->assertForbidden();
    }

    public function test_player_can_view_notifications_page_fetch_feed_and_mark_read(): void
    {
        $user = new User(['name' => 'Aarav', 'email' => 'aarav@tournax.test']);
        $user->id = 31;
        $user->setRelation('roles', new EloquentCollection());

        $record = new Notification([
            'user_id'    => 31,
            'title'      => 'Lobby Room Unlocked · Match 1',
            'message'    => 'Room ID & Password for BGMI Series are now live.',
            'type'       => NotificationType::RoomPublished,
            'action_url' => '/player/matches',
        ]);
        $record->id = 900;
        $record->created_at = Carbon::now()->subMinutes(2);

        $paginator = new LengthAwarePaginator(
            items: [$record],
            total: 1,
            perPage: 10,
            currentPage: 1,
        );

        $repo = Mockery::mock(NotificationRepositoryInterface::class);
        $repo->shouldReceive('paginateForUser')->once()->with(31, 10)->andReturn($paginator);
        $repo->shouldReceive('getForUser')->once()->with(31, 10)->andReturn(collect([$record]));
        $repo->shouldReceive('countUnreadForUser')->twice()->with(31)->andReturn(1);
        $repo->shouldReceive('markAsRead')->once()->with(31, 900);
        $repo->shouldReceive('countUnreadForUser')->once()->with(31)->andReturn(0);
        $repo->shouldReceive('markAllAsRead')->once()->with(31);

        $this->app->instance(NotificationRepositoryInterface::class, $repo);

        $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->get('/player/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Player/Notifications')
                ->where('inbox.unreadCount', 1)
                ->where('inbox.pagination.total', 1)
                ->where('inbox.pagination.per_page', 10)
                ->where('inbox.pagination.current_page', 1)
                ->where('inbox.pagination.last_page', 1)
                ->where('inbox.notifications.0.title', 'Lobby Room Unlocked · Match 1')
                ->where('inbox.notifications.0.isRead', false)
                ->where('inbox.notifications.0.actionUrl', '/player/matches')
            );

        $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->getJson('/player/notifications/feed')
            ->assertOk()
            ->assertJsonPath('unreadCount', 1)
            ->assertJsonPath('notifications.0.title', 'Lobby Room Unlocked · Match 1')
            ->assertJsonPath('notifications.0.type', 'room_published')
            ->assertJsonPath('notifications.0.actionUrl', '/player/matches');

        $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->patchJson('/player/notifications/900/read')
            ->assertOk()
            ->assertJsonPath('unreadCount', 0);

        $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->postJson('/player/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('unreadCount', 0);
    }

    public function test_player_notifications_page_paginates_when_more_than_ten_notifications_exist(): void
    {
        $user = new User(['name' => 'Aarav', 'email' => 'aarav@tournax.test']);
        $user->id = 31;
        $user->setRelation('roles', new EloquentCollection());

        $pageTwoItems = collect(range(11, 15))->map(function (int $index): Notification {
            $item = new Notification([
                'user_id'    => 31,
                'title'      => "Alert #{$index}",
                'message'    => "Notification body #{$index}",
                'type'       => NotificationType::MatchScheduled,
                'action_url' => '/player/matches',
            ]);
            $item->id = 1000 - $index;
            $item->created_at = Carbon::now()->subMinutes($index);

            return $item;
        })->all();

        $paginator = new LengthAwarePaginator(
            items: $pageTwoItems,
            total: 15,
            perPage: 10,
            currentPage: 2,
        );

        $repo = Mockery::mock(NotificationRepositoryInterface::class);
        $repo->shouldReceive('paginateForUser')->once()->with(31, 10)->andReturn($paginator);
        $repo->shouldReceive('countUnreadForUser')->once()->with(31)->andReturn(4);

        $this->app->instance(NotificationRepositoryInterface::class, $repo);

        $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->get('/player/notifications?page=2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Player/Notifications')
                ->where('inbox.unreadCount', 4)
                ->has('inbox.notifications', 5)
                ->where('inbox.notifications.0.title', 'Alert #11')
                ->where('inbox.pagination.current_page', 2)
                ->where('inbox.pagination.last_page', 2)
                ->where('inbox.pagination.per_page', 10)
                ->where('inbox.pagination.total', 15)
                ->where('inbox.pagination.from', 11)
                ->where('inbox.pagination.to', 15)
            );
    }

    public function test_notification_service_persists_and_broadcasts_over_private_pusher_channel(): void
    {
        config([
            'broadcasting.default'                => 'pusher',
            'broadcasting.connections.pusher.key' => 'test-pusher-key',
        ]);

        Event::fake([PlayerNotificationBroadcast::class]);

        $created = new Notification([
            'user_id'       => 88,
            'tournament_id' => 12,
            'team_id'       => 45,
            'title'         => "Squad 'StormX' Approved!",
            'message'       => 'Your entry for Winter Cup was accepted and enrolled.',
            'type'          => NotificationType::TeamApproved,
            'action_url'    => '/player/dashboard',
        ]);
        $created->id = 501;
        $created->created_at = Carbon::now();

        $repo = Mockery::mock(NotificationRepositoryInterface::class);
        $repo->shouldReceive('create')
            ->once()
            ->with(Mockery::on(fn (array $attrs): bool => $attrs['user_id'] === 88
                && $attrs['type'] === NotificationType::TeamApproved->value
                && $attrs['action_url'] === '/player/dashboard?tournament=12'))
            ->andReturn($created);

        $roomNotif = new Notification([
            'user_id'       => 88,
            'tournament_id' => 12,
            'title'         => 'Lobby Room Unlocked · Match 1',
            'message'       => 'Room ID & Password for Winter Cup are now live in Match Lobbies.',
            'type'          => NotificationType::RoomPublished,
            'action_url'    => '/player/matches?match=200',
        ]);
        $roomNotif->id = 502;
        $roomNotif->created_at = Carbon::now();

        $repo->shouldReceive('resolveUserIdsForMatch')
            ->once()
            ->andReturn([88]);
        $repo->shouldReceive('create')
            ->once()
            ->with(Mockery::on(fn (array $attrs): bool => $attrs['user_id'] === 88
                && $attrs['type'] === NotificationType::RoomPublished->value
                && $attrs['action_url'] === '/player/matches?match=200'))
            ->andReturn($roomNotif);

        $service = new PlayerNotificationService($repo);

        $tournament = new Tournament(['name' => 'Winter Cup']);
        $tournament->id = 12;
        $tournament->setRelation('settings', new TournamentSetting(['check_in_enabled' => true]));

        $participation = new TournamentParticipationRequest([
            'tournament_id'    => 12,
            'user_id'          => 88,
            'team_name'        => 'StormX',
            'approved_team_id' => 45,
        ]);

        $service->notifyParticipationReviewed($participation, $tournament, ParticipationRequestStatusEnum::Approved);

        $stage = new Stage(['tournament_id' => 12]);
        $stage->setRelation('tournament', $tournament);
        $round = new Round([]);
        $round->setRelation('stage', $stage);
        $group = new Group([]);
        $group->setRelation('round', $round);

        $match = new GameMatch(['match_number' => 1, 'name' => 'Match 1', 'room_id' => '776655', 'room_published_at' => Carbon::now()]);
        $match->id = 200;
        $match->setRelation('group', $group);
        $match->setRelation('teams', new EloquentCollection([new Team(['name' => 'StormX'])]));

        $service->notifyRoomPublished($match);

        Event::assertDispatched(PlayerNotificationBroadcast::class, 2);
        Event::assertDispatched(PlayerNotificationBroadcast::class, function (PlayerNotificationBroadcast $event): bool {
            $channels = $event->broadcastOn();

            return $event->userId === 88
                && $event->broadcastAs() === 'player.notification.created'
                && count($channels) === 1
                && $channels[0]->name === 'private-player.user.88';
        });
    }

    public function test_deep_link_query_params_filter_matches_and_requests_to_target_record(): void
    {
        $user = new User(['name' => 'Aarav', 'email' => 'aarav@tournax.test']);
        $user->id = 42;
        $user->setRelation('roles', new EloquentCollection());

        $matchesRepo = Mockery::mock(PlayerMatchesRepositoryInterface::class);
        $matchesRepo->shouldReceive('getTeamIdsForUser')->once()->with(42)->andReturn([]);
        $this->app->instance(PlayerMatchesRepositoryInterface::class, $matchesRepo);

        $participationRepo = Mockery::mock(TournamentParticipationRepositoryInterface::class);
        $participationRepo->shouldReceive('getByUser')->once()->with(42)->andReturn(new EloquentCollection());
        $this->app->instance(TournamentParticipationRepositoryInterface::class, $participationRepo);

        $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->get('/player/matches?match=200')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Player/Matches')
                ->where('focusedMatchId', 200)
            );

        $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->get('/player/requests?ref=tx-apprv1')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Player/Requests')
                ->where('initialSearch', 'TX-APPRV1')
            );
    }
}

