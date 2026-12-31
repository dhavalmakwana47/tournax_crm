<?php

declare(strict_types=1);

namespace App\Providers;

use App\Enums\OcrDriver;
use App\Enums\RoleEnum;
use App\Models\User;
use App\Repositories\Contracts\AdminDashboardRepositoryInterface;
use App\Repositories\Contracts\AdminSubscriptionRepositoryInterface;
use App\Repositories\Contracts\AppErrorLogRepositoryInterface;
use App\Repositories\Contracts\AppSettingRepositoryInterface;
use App\Repositories\Contracts\BlogRepositoryInterface;
use App\Repositories\Contracts\ContactSubmissionRepositoryInterface;
use App\Repositories\Contracts\DonationRepositoryInterface;
use App\Services\Contracts\RazorpayGatewayInterface;
use App\Services\RazorpayService;
use App\Repositories\Contracts\GameRepositoryInterface;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\LeaderboardRepositoryInterface;
use App\Repositories\Contracts\PlayerLeaderboardRepositoryInterface;
use App\Repositories\Contracts\LiveMatchScoreRepositoryInterface;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Repositories\Contracts\MatchResultRepositoryInterface;
use App\Repositories\Contracts\MatchResultSubmissionRepositoryInterface;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\OcrUsageRepositoryInterface;
use App\Repositories\Contracts\OrganizationRepositoryInterface;
use App\Repositories\Contracts\OrganizerSubscriptionRepositoryInterface;
use App\Repositories\Contracts\PermissionRepositoryInterface;
use App\Repositories\Contracts\PlanQuotaRepositoryInterface;
use App\Repositories\Contracts\PlayerCheckInRepositoryInterface;
use App\Repositories\Contracts\PlayerDashboardRepositoryInterface;
use App\Repositories\Contracts\PlayerMatchesRepositoryInterface;
use App\Repositories\Contracts\PlayerSquadRepositoryInterface;
use App\Repositories\Contracts\PlayerStatsRepositoryInterface;
use App\Repositories\Contracts\PointSystemRepositoryInterface;
use App\Repositories\Contracts\ProfileRepositoryInterface;
use App\Repositories\Contracts\PushSubscriptionRepositoryInterface;
use App\Repositories\Contracts\RazorpayWebhookEventRepositoryInterface;
use App\Repositories\Contracts\RoleRepositoryInterface;
use App\Repositories\Contracts\RoundRepositoryInterface;
use App\Repositories\Contracts\ScrimRepositoryInterface;
use App\Repositories\Contracts\StageRepositoryInterface;
use App\Repositories\Contracts\SubscriptionFeatureRepositoryInterface;
use App\Repositories\Contracts\SubscriptionPlanRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TemplateRepositoryInterface;
use App\Repositories\Contracts\TournamentCompletionGuardRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Repositories\Contracts\TournamentPollRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Contracts\UserRoleRepositoryInterface;
use App\Repositories\Eloquent\AdminDashboardRepository;
use App\Repositories\Eloquent\AdminSubscriptionRepository;
use App\Repositories\Eloquent\AppErrorLogRepository;
use App\Repositories\Eloquent\AppSettingRepository;
use App\Repositories\Eloquent\BlogRepository;
use App\Repositories\Eloquent\ContactSubmissionRepository;
use App\Repositories\Eloquent\DonationRepository;
use App\Repositories\Eloquent\GameRepository;
use App\Repositories\Eloquent\GroupRepository;
use App\Repositories\Eloquent\LeaderboardRepository;
use App\Repositories\Eloquent\PlayerLeaderboardRepository;
use App\Repositories\Eloquent\LiveMatchScoreRepository;
use App\Repositories\Eloquent\MatchRepository;
use App\Repositories\Eloquent\MatchResultRepository;
use App\Repositories\Eloquent\MatchResultSubmissionRepository;
use App\Repositories\Eloquent\NotificationRepository;
use App\Repositories\Eloquent\OcrUsageRepository;
use App\Repositories\Eloquent\OrganizationRepository;
use App\Repositories\Eloquent\OrganizerSubscriptionRepository;
use App\Repositories\Eloquent\PermissionRepository;
use App\Repositories\Eloquent\PlanQuotaRepository;
use App\Repositories\Eloquent\PlayerCheckInRepository;
use App\Repositories\Eloquent\PlayerDashboardRepository;
use App\Repositories\Eloquent\PlayerMatchesRepository;
use App\Repositories\Eloquent\PlayerSquadRepository;
use App\Repositories\Eloquent\PlayerStatsRepository;
use App\Repositories\Eloquent\PointSystemRepository;
use App\Repositories\Eloquent\ProfileRepository;
use App\Repositories\Eloquent\PushSubscriptionRepository;
use App\Repositories\Eloquent\RazorpayWebhookEventRepository;
use App\Repositories\Eloquent\RoleRepository;
use App\Repositories\Eloquent\RoundRepository;
use App\Repositories\Eloquent\ScrimRepository;
use App\Repositories\Eloquent\StageRepository;
use App\Repositories\Eloquent\TournamentCompletionGuardRepository;
use App\Repositories\Eloquent\SubscriptionFeatureRepository;
use App\Repositories\Eloquent\SubscriptionPlanRepository;
use App\Repositories\Eloquent\TeamRepository;
use App\Repositories\Eloquent\TemplateRepository;
use App\Repositories\Eloquent\TournamentParticipationRepository;
use App\Repositories\Eloquent\TournamentPollRepository;
use App\Repositories\Eloquent\TournamentRepository;
use App\Repositories\Eloquent\UserRepository;
use App\Services\Admin\PushNotificationSettingsService;
use App\Services\AdminCommandService;
use App\Services\Ai\GeminiClientFactory;
use App\Services\Ai\GeminiClientFactoryInterface;
use App\Services\ForgotPasswordService;
use App\Services\Ocr\Contracts\MatchScoreboardOcrDriverInterface;
use App\Services\Ocr\GeminiScoreboardOcrDriver;
use App\Services\Ocr\TesseractScoreboardOcrDriver;
use App\Services\OtpService;
use App\Services\Player\MatchRoomVaultFormatter;
use App\Services\Player\PlayerDashboardService;
use App\Services\Player\PlayerNotificationService;
use App\Services\Player\PlayerParticipationRequestService;
use App\Services\Player\PlayerSquadService;
use App\Services\Player\PlayerStatsService;
use App\Services\Player\PlayerTournamentService;
use App\Services\Player\WebPushService;
use App\Services\TournamentRegistrationService;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Process\Factory as ProcessFactory;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(GameRepositoryInterface::class, GameRepository::class);
        $this->app->bind(OrganizerSubscriptionRepositoryInterface::class, OrganizerSubscriptionRepository::class);
        $this->app->bind(RazorpayWebhookEventRepositoryInterface::class, RazorpayWebhookEventRepository::class);
        $this->app->bind(ProfileRepositoryInterface::class, ProfileRepository::class);
        $this->app->bind(RoleRepositoryInterface::class, RoleRepository::class);
        $this->app->bind(PermissionRepositoryInterface::class, PermissionRepository::class);
        $this->app->bind(UserRoleRepositoryInterface::class, UserRoleRepository::class);
        $this->app->bind(SubscriptionPlanRepositoryInterface::class, SubscriptionPlanRepository::class);
        $this->app->bind(PlanQuotaRepositoryInterface::class, PlanQuotaRepository::class);
        $this->app->bind(SubscriptionFeatureRepositoryInterface::class, SubscriptionFeatureRepository::class);
        $this->app->bind(TournamentRepositoryInterface::class, TournamentRepository::class);
        $this->app->bind(TournamentCompletionGuardRepositoryInterface::class, TournamentCompletionGuardRepository::class);
        $this->app->bind(StageRepositoryInterface::class, StageRepository::class);
        $this->app->bind(RoundRepositoryInterface::class, RoundRepository::class);
        $this->app->bind(GroupRepositoryInterface::class, GroupRepository::class);
        $this->app->bind(MatchRepositoryInterface::class, MatchRepository::class);
        $this->app->bind(PointSystemRepositoryInterface::class, PointSystemRepository::class);
        $this->app->bind(TeamRepositoryInterface::class, TeamRepository::class);
        $this->app->bind(TemplateRepositoryInterface::class, TemplateRepository::class);
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(MatchResultRepositoryInterface::class, MatchResultRepository::class);
        $this->app->bind(MatchResultSubmissionRepositoryInterface::class, MatchResultSubmissionRepository::class);
        $this->app->bind(LeaderboardRepositoryInterface::class, LeaderboardRepository::class);
        $this->app->bind(PlayerLeaderboardRepositoryInterface::class, PlayerLeaderboardRepository::class);
        $this->app->bind(ContactSubmissionRepositoryInterface::class, ContactSubmissionRepository::class);
        $this->app->bind(DonationRepositoryInterface::class, DonationRepository::class);
        $this->app->bind(RazorpayGatewayInterface::class, RazorpayService::class);
        $this->app->bind(LiveMatchScoreRepositoryInterface::class, LiveMatchScoreRepository::class);
        $this->app->bind(OrganizationRepositoryInterface::class, OrganizationRepository::class);
        $this->app->bind(TournamentParticipationRepositoryInterface::class, TournamentParticipationRepository::class);
        $this->app->bind(TournamentPollRepositoryInterface::class, TournamentPollRepository::class);
        $this->app->bind(ScrimRepositoryInterface::class, ScrimRepository::class);
        $this->app->bind(BlogRepositoryInterface::class, BlogRepository::class);
        $this->app->bind(AdminDashboardRepositoryInterface::class, AdminDashboardRepository::class);
        $this->app->bind(AdminSubscriptionRepositoryInterface::class, AdminSubscriptionRepository::class);
        $this->app->bind(OcrUsageRepositoryInterface::class, OcrUsageRepository::class);
        $this->app->bind(GeminiClientFactoryInterface::class, GeminiClientFactory::class);
        $this->app->bind(MatchScoreboardOcrDriverInterface::class, function ($app): MatchScoreboardOcrDriverInterface {
            $default = OcrDriver::tryFrom((string) config('services.ocr.default_driver', 'tesseract')) ?? OcrDriver::Tesseract;

            return $default === OcrDriver::Gemini
                ? $app->make(GeminiScoreboardOcrDriver::class)
                : $app->make(TesseractScoreboardOcrDriver::class);
        });
        $this->app->bind(PlayerCheckInRepositoryInterface::class, PlayerCheckInRepository::class);
        $this->app->bind(PlayerDashboardRepositoryInterface::class, PlayerDashboardRepository::class);
        $this->app->bind(PlayerSquadRepositoryInterface::class, PlayerSquadRepository::class);
        $this->app->bind(PlayerMatchesRepositoryInterface::class, PlayerMatchesRepository::class);
        $this->app->bind(PlayerStatsRepositoryInterface::class, PlayerStatsRepository::class);
        $this->app->bind(NotificationRepositoryInterface::class, NotificationRepository::class);
        $this->app->bind(PushSubscriptionRepositoryInterface::class, PushSubscriptionRepository::class);
        $this->app->bind(AppSettingRepositoryInterface::class, AppSettingRepository::class);
        $this->app->bind(AppErrorLogRepositoryInterface::class, AppErrorLogRepository::class);
        $this->app->bind(PlayerTournamentService::class, PlayerTournamentService::class);

        $this->app->bind(PushNotificationSettingsService::class, fn ($app): PushNotificationSettingsService => new PushNotificationSettingsService(
            $app->make(AppSettingRepositoryInterface::class),
        ));

        $this->app->bind(WebPushService::class, fn ($app): WebPushService => new WebPushService(
            $app->make(PushSubscriptionRepositoryInterface::class),
            $app->make(PushNotificationSettingsService::class),
        ));

        $this->app->bind(PlayerNotificationService::class, fn ($app): PlayerNotificationService => new PlayerNotificationService(
            $app->make(NotificationRepositoryInterface::class),
            $app->make(PushNotificationSettingsService::class),
            $app->make(WebPushService::class),
        ));

        $this->app->bind(TournamentRegistrationService::class, fn ($app): TournamentRegistrationService => new TournamentRegistrationService(
            $app->make(TournamentRepositoryInterface::class),
            $app->make(TeamRepositoryInterface::class),
            $app->make(TournamentParticipationRepositoryInterface::class),
            $app->make(PlayerNotificationService::class),
        ));

        $this->app->bind(AdminCommandService::class, fn ($app): AdminCommandService => new AdminCommandService(
            $app->make(ConsoleKernel::class),
            $app,
            $app->make(LoggerInterface::class),
            $app->make(ProcessFactory::class),
        ));

        $this->app->bind(ForgotPasswordService::class, fn ($app): ForgotPasswordService => new ForgotPasswordService(
            $app->make(OtpService::class),
            $app->make(UserRepositoryInterface::class),
        ));

        $this->app->bind(PlayerDashboardService::class, fn ($app): PlayerDashboardService => new PlayerDashboardService(
            $app->make(PlayerDashboardRepositoryInterface::class),
            $app->make(TournamentParticipationRepositoryInterface::class),
            $app->make(PlayerParticipationRequestService::class),
            $app->make(MatchRoomVaultFormatter::class),
            $app->make(PlayerStatsService::class),
        ));

        $this->app->bind(PlayerSquadService::class, fn ($app): PlayerSquadService => new PlayerSquadService(
            $app->make(PlayerSquadRepositoryInterface::class),
            $app->make(PlayerStatsService::class),
        ));
    }

    public function boot(): void
    {
        Gate::define('viewLogViewer', static function (?User $user): bool {
            return $user?->hasRole(RoleEnum::SuperAdmin->value) ?? false;
        });
    }
}
