<?php

declare(strict_types=1);

namespace App\Services\Player;

use App\Enums\MatchSubmissionStatus;
use App\Enums\MatchSubmissionType;
use App\Enums\NotificationType;
use App\Enums\ParticipationRequestStatusEnum;
use App\Events\PlayerNotificationBroadcast;
use App\Models\GameMatch;
use App\Models\MatchResultSubmission;
use App\Models\Notification;
use App\Models\Tournament;
use App\Models\TournamentParticipationRequest;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Services\Admin\PushNotificationSettingsService;
use BackedEnum;
use Illuminate\Support\Facades\Log;
use Throwable;

final readonly class PlayerNotificationService
{
    public function __construct(
        private NotificationRepositoryInterface $notificationRepository,
        private ?PushNotificationSettingsService $pushSettingsService = null,
        private ?WebPushService $webPushService = null,
    ) {}

    /**
     * @return array{unreadCount: int, notifications: array<int, array<string, mixed>>, pagination: array<string, mixed>}
     */
    public function getPaginatedInbox(int $userId, int $perPage = 10): array
    {
        $paginator = $this->notificationRepository->paginateForUser($userId, $perPage);

        return [
            'unreadCount'   => $this->notificationRepository->countUnreadForUser($userId),
            'notifications' => collect($paginator->items())->map(fn (Notification $item): array => $this->format($item))->values()->all(),
            'pagination'    => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
        ];
    }

    /**
     * @return array{unreadCount: int, notifications: array<int, array<string, mixed>>}
     */
    public function getInboxSummary(int $userId, int $limit = 10): array
    {
        $items = $this->notificationRepository->getForUser($userId, $limit);

        return [
            'unreadCount'   => $this->notificationRepository->countUnreadForUser($userId),
            'notifications' => $items->map(fn (Notification $item): array => $this->format($item))->values()->all(),
        ];
    }

    public function countUnread(int $userId): int
    {
        return $this->notificationRepository->countUnreadForUser($userId);
    }

    public function markRead(int $userId, int $notificationId): void
    {
        $this->notificationRepository->markAsRead($userId, $notificationId);
    }

    public function markAllRead(int $userId): void
    {
        $this->notificationRepository->markAllAsRead($userId);
    }

    public function notifyParticipationReviewed(
        TournamentParticipationRequest $request,
        Tournament $tournament,
        ParticipationRequestStatusEnum $status,
        ?string $reason = null,
    ): void {
        if ($request->user_id === null) {
            return;
        }

        $refQuery = ! empty($request->reference_code)
            ? '?ref='.urlencode((string) $request->reference_code)
            : '';

        if ($status === ParticipationRequestStatusEnum::Approved) {
            $this->dispatchToUsers(
                userIds: [(int) $request->user_id],
                type: NotificationType::TeamApproved,
                title: "Squad '{$request->team_name}' Approved!",
                message: "Your entry for {$tournament->name} was accepted and enrolled.",
                actionUrl: $refQuery !== '' ? "/player/requests{$refQuery}" : "/player/dashboard?tournament={$tournament->id}",
                tournamentId: $tournament->id,
                teamId: $request->approved_team_id,
            );

            return;
        }

        $suffix = $reason ? " Reason: {$reason}" : '';

        $this->dispatchToUsers(
            userIds: [(int) $request->user_id],
            type: NotificationType::TeamRejected,
            title: "Application Update: {$request->team_name}",
            message: "Your entry for {$tournament->name} was declined.{$suffix}",
            actionUrl: "/player/requests{$refQuery}",
            tournamentId: $tournament->id,
        );
    }

    public function notifyRoomPublished(GameMatch $match): void
    {
        $match->loadMissing([
            'group.round.stage.tournament.settings',
            'teams:id',
        ]);

        $tournament = $match->group?->round?->stage?->tournament;
        $requireCheckedIn = (bool) ($tournament?->settings?->check_in_enabled ?? false);
        $userIds = $this->notificationRepository->resolveUserIdsForMatch($match, $requireCheckedIn);

        if ($userIds === []) {
            return;
        }

        $matchName = $match->name ?: 'Match #'.($match->match_number ?? $match->id);
        $eventName = $tournament?->name ?? 'Tournament';

        $this->dispatchToUsers(
            userIds: $userIds,
            type: NotificationType::RoomPublished,
            title: "Lobby Room Unlocked · {$matchName}",
            message: "Room ID & Password for {$eventName} are now live in Match Lobbies.",
            actionUrl: "/player/matches?match={$match->id}",
            tournamentId: $tournament?->id,
        );
    }

    public function notifyMatchScheduled(GameMatch $match): void
    {
        $match->loadMissing(['group.round.stage.tournament', 'teams:id']);
        $userIds = $this->notificationRepository->resolveUserIdsForMatch($match);

        if ($userIds === []) {
            return;
        }

        $tournament = $match->group?->round?->stage?->tournament;
        $matchName = $match->name ?: 'Match #'.($match->match_number ?? $match->id);
        $timeLabel = \App\Support\TimeDisplay::dateTimeShort($match->scheduled_at) ?? 'TBD';

        $this->dispatchToUsers(
            userIds: $userIds,
            type: NotificationType::MatchScheduled,
            title: "{$matchName} Scheduled ({$timeLabel})",
            message: ($tournament?->name ?? 'Tournament').' lobby slot details are ready.',
            actionUrl: "/player/matches?match={$match->id}",
            tournamentId: $tournament?->id,
        );
    }

    public function notifyResultsUploaded(GameMatch $match): void
    {
        $match->loadMissing(['group.round.stage.tournament', 'scrimSession.series', 'teams:id']);
        $userIds = $this->notificationRepository->resolveUserIdsForMatch($match);

        if ($userIds === []) {
            return;
        }

        $tournament = $match->group?->round?->stage?->tournament;
        $matchName = $match->name ?: 'Match #'.($match->match_number ?? $match->id);

        $this->dispatchToUsers(
            userIds: $userIds,
            type: NotificationType::ResultUploaded,
            title: "Match Results Posted · {$matchName}",
            message: 'View placement, squad kills, and updated standings on your scorecard.',
            actionUrl: "/player/matches?match={$match->id}&status=completed",
            tournamentId: $tournament?->id,
        );
    }

    public function notifyMatchSubmissionReviewed(MatchResultSubmission $submission): void
    {
        if (! $submission->submitted_by) {
            return;
        }

        $match = $submission->match;
        $tournament = $match?->group?->round?->stage?->tournament;
        $matchName = $match?->name ?: ('Match #'.($match?->match_number ?? $submission->match_id));

        $type = $submission->type instanceof MatchSubmissionType
            ? $submission->type
            : (MatchSubmissionType::tryFrom((string) $submission->type) ?? MatchSubmissionType::Proof);
        $status = $submission->status instanceof MatchSubmissionStatus
            ? $submission->status
            : (MatchSubmissionStatus::tryFrom((string) $submission->status) ?? MatchSubmissionStatus::Pending);

        $isApproved = $status === MatchSubmissionStatus::Approved;
        $kindLabel = $type === MatchSubmissionType::Dispute ? 'Score Dispute' : 'Match Proof';
        $title = $isApproved
            ? "{$kindLabel} Verified · {$matchName}"
            : "{$kindLabel} Declined · {$matchName}";

        $message = $submission->organizer_note
            ? "Organizer note: {$submission->organizer_note}"
            : ($isApproved
                ? 'Your screenshot submission has been reviewed by the organizer.'
                : 'Your screenshot submission was declined. Check match standings for details.');

        $this->dispatchToUsers(
            userIds: [(int) $submission->submitted_by],
            type: NotificationType::TournamentUpdate,
            title: $title,
            message: $message,
            actionUrl: "/player/matches?match={$submission->match_id}",
            tournamentId: $tournament?->id,
            teamId: (int) $submission->team_id,
        );
    }

    /**
     * @param  array<int, int>  $userIds
     */
    public function dispatchToUsers(
        array $userIds,
        NotificationType $type,
        string $title,
        string $message,
        ?string $actionUrl = null,
        ?int $tournamentId = null,
        ?int $teamId = null,
    ): void {
        $targets = array_values(array_unique(array_filter(array_map('intval', $userIds))));

        foreach ($targets as $userId) {
            $record = $this->notificationRepository->create([
                'user_id'       => $userId,
                'tournament_id' => $tournamentId,
                'team_id'       => $teamId,
                'title'         => $title,
                'message'       => $message,
                'type'          => $type->value,
                'action_url'    => $actionUrl,
            ]);

            $formatted = $this->format($record);
            $this->broadcastSafely($userId, $formatted);
            $this->webPushService?->dispatchToUser($userId, $formatted);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function format(Notification $notification): array
    {
        $type = $notification->type instanceof NotificationType
            ? $notification->type
            : (NotificationType::tryFrom((string) $notification->type) ?? NotificationType::TournamentUpdate);

        return [
            'id'             => $notification->id,
            'title'          => $notification->title,
            'message'        => $notification->message,
            'type'           => $type->value,
            'typeLabel'      => $type->label(),
            'icon'           => $type->icon(),
            'actionUrl'      => $notification->action_url ?: '/player/dashboard',
            'tournamentId'   => $notification->tournament_id,
            'isRead'         => $notification->read_at !== null,
            'readAt'         => $notification->read_at?->toIso8601String(),
            'createdAt'      => $notification->created_at?->toIso8601String(),
            'createdAtHuman' => $notification->created_at?->diffForHumans() ?? 'Just now',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function broadcastSafely(int $userId, array $payload): void
    {
        $enabled = $this->pushSettingsService !== null
            ? $this->pushSettingsService->shouldBroadcastPusherNotifications()
            : (config('broadcasting.default') === 'pusher' && ! empty(config('broadcasting.connections.pusher.key')));

        if (! $enabled) {
            return;
        }

        try {
            event(new PlayerNotificationBroadcast($userId, $payload));
        } catch (Throwable $exception) {
            Log::warning('Pusher player notification broadcast skipped', [
                'user_id' => $userId,
                'error'   => $exception->getMessage(),
            ]);
        }
    }
}

