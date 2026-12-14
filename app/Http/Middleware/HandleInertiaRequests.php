<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\RoleEnum;
use App\Models\User;
use App\Repositories\Contracts\PlayerMatchesRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Services\Admin\PushNotificationSettingsService;
use App\Services\PlanQuotaService;
use App\Services\Player\PlayerNotificationService;
use App\Services\Player\WebPushService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Defines the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $user ? [
                    'id'                                   => $user->id,
                    'name'                                 => $user->name,
                    'username'                             => $user->username,
                    'avatar'                               => fn (): string => $user->resolvedAvatarUrl(),
                    'email'                                => $user->email,
                    'organization_name'                    => fn (): ?string => $this->resolveOrganizationName($user),
                    'pending_participation_requests_count' => fn (): int => $this->resolvePendingParticipationRequestsCount($user),
                    'unread_notifications_count'           => fn (): int => $this->resolveUnreadNotificationsCount($user),
                    'live_matches_count'                   => fn (): int => $this->resolveLiveMatchesCount($user),
                    'organizer_plan'                       => fn (): ?array => $this->resolveOrganizerPlan($user),
                    'has_gemini_api_key'                   => fn (): bool => $user->hasGeminiApiKey(),
                    'gemini_api_key_masked'                => fn (): ?string => $user->maskedGeminiApiKey(),
                    'roles'                                => $user->getRoleNames(),
                ] : null,
            ],
            'flash' => [
                'success'          => fn () => $request->session()->get('success'),
                'error'            => fn () => $request->session()->get('error'),
                'upgrade_required' => fn (): bool => (bool) $request->session()->get('upgrade_required', false),
                'import_report'    => fn () => $request->session()->get('import_report'),
            ],
            'pusher' => fn (): array => $this->resolvePusherConfig(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvePusherConfig(): array
    {
        $settings = app(PushNotificationSettingsService::class);
        $webPush = app(WebPushService::class);
        $hasKey = config('broadcasting.default') === 'pusher'
            && ! empty(config('broadcasting.connections.pusher.key'));

        return [
            'enabled'                => $hasKey,
            'notifications_enabled'  => $hasKey && $settings->isPusherNotificationsEnabled(),
            'browser_alerts_enabled' => $settings->isPusherNotificationsEnabled()
                && $settings->isBrowserAlertsEnabled()
                && ($hasKey || $webPush->isConfigured()),
            'webpush_enabled'        => $webPush->shouldDeliverWebPush(),
            'vapid_public_key'       => $webPush->shouldDeliverWebPush() ? $webPush->getPublicKey() : null,
            'key'                    => config('broadcasting.connections.pusher.key'),
            'cluster'                => config('broadcasting.connections.pusher.options.cluster', 'ap2'),
        ];
    }

    private function resolveOrganizationName(User $user): ?string
    {
        if ($user->relationLoaded('organization')) {
            return $user->organization?->name;
        }

        if (! $user->exists || ! $user->hasRole(RoleEnum::Organizer->value)) {
            return null;
        }

        return $user->organization?->name;
    }

    private function resolvePendingParticipationRequestsCount(User $user): int
    {
        if (! $user->exists || ! $user->hasRole(RoleEnum::Organizer->value)) {
            return 0;
        }

        return app(TournamentParticipationRepositoryInterface::class)
            ->countPendingByOrganizer((int) $user->id);
    }

    private function resolveUnreadNotificationsCount(User $user): int
    {
        if (! $user->exists || ! $user->hasRole(RoleEnum::Player->value)) {
            return 0;
        }

        return app(PlayerNotificationService::class)
            ->countUnread((int) $user->id);
    }

    private function resolveLiveMatchesCount(User $user): int
    {
        if (! $user->exists || ! $user->hasRole(RoleEnum::Player->value)) {
            return 0;
        }

        return app(PlayerMatchesRepositoryInterface::class)
            ->countLiveMatchesForUser((int) $user->id);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveOrganizerPlan(User $user): ?array
    {
        if (! $user->exists || ! $user->hasRole(RoleEnum::Organizer->value)) {
            return null;
        }

        return app(PlanQuotaService::class)
            ->getOrganizerPlanSummary((int) $user->id)
            ->toArray();
    }
}
