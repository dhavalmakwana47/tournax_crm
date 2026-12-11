<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use App\DTOs\Ocr\LogOcrUsageDTO;
use App\DTOs\OrganizerPlanSummaryDTO;
use App\DTOs\Tournament\GenerateTournamentCopilotDTO;
use App\DTOs\Tournament\TournamentCopilotResultDTO;
use App\Enums\AiFeature;
use App\Enums\OcrDriver;
use App\Enums\OcrUsageStatus;
use App\Exceptions\MatchException;
use App\Exceptions\TournamentCopilotException;
use App\Models\Game;
use App\Repositories\Contracts\GameRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Admin\AiUsageService;
use App\Services\Ai\GeminiClientFactoryInterface;
use App\Services\PlanQuotaService;
use Gemini\Data\GenerationConfig;
use Gemini\Enums\ResponseMimeType;
use Gemini\Laravel\Exceptions\MissingApiKey;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

class TournamentCopilotService
{
    public function __construct(
        private readonly GameRepositoryInterface $gameRepository,
        private readonly UserRepositoryInterface $userRepository,
        private readonly PlanQuotaService $planQuotaService,
        private readonly AiUsageService $aiUsageService,
        private readonly GeminiClientFactoryInterface $geminiClientFactory,
        private readonly TournamentCopilotPromptBuilder $promptBuilder,
        private readonly TournamentCopilotBlueprintSanitizer $sanitizer,
        private readonly TournamentCopilotSourceResolver $sourceResolver,
        private readonly TournamentCopilotSourceCloneBuilder $sourceCloneBuilder,
    ) {}

    public function generate(GenerateTournamentCopilotDTO $dto, int $organizerId): TournamentCopilotResultDTO
    {
        $this->aiUsageService->ensureFeatureEnabled(AiFeature::TournamentCopilot);

        $games = $this->gameRepository->allActive();
        $plan = $this->planQuotaService->getOrganizerPlanSummary($organizerId);
        $personalKey = $this->resolvePersonalApiKey($organizerId);
        $keySource = $personalKey !== null ? 'personal' : 'system';
        $model = (string) config('services.ocr.gemini_model', 'gemini-3.5-flash-lite');
        $startedAt = microtime(true);
        $sourceContext = $this->resolveSourceContext($dto->prompt, $organizerId, $plan);

        // Only skip Gemini when an owned tournament was actually matched for clone.
        if ($this->canCloneLocally($sourceContext)) {
            try {
                $payload = $this->mergeSourceIntoPayload([
                    'tournament' => [],
                    'stages_blueprint' => [],
                    'point_system' => [],
                    'teams_seed' => [],
                    'warnings' => [],
                ], $sourceContext);
                $result = $this->sanitizer->sanitize($payload, $games, $plan, $dto)->withKeySource($keySource);
                $result = $this->appendCloneWarnings($result, $sourceContext);
            } catch (Throwable $e) {
                $this->logUsage(
                    $organizerId,
                    'tournax-local-clone',
                    $keySource,
                    $startedAt,
                    $this->failureStatus($e),
                    $this->redact($e->getMessage()),
                );
                throw $e instanceof TournamentCopilotException ? $e : $this->normalizeError($e);
            }

            $this->logUsage(
                $organizerId,
                'tournax-local-clone',
                $keySource,
                $startedAt,
                OcrUsageStatus::Success,
                null,
            );

            return $result;
        }

        try {
            $parsed = $this->requestBlueprint(
                $dto,
                $games,
                $plan,
                $personalKey,
                $model,
                $organizerId,
                $sourceContext['teams_seed'],
                $sourceContext['source_name'],
            );
            $payload = $this->mergeSourceIntoPayload($parsed['payload'], $sourceContext);
            $result = $this->sanitizer->sanitize($payload, $games, $plan, $dto)->withKeySource($keySource);
            $result = $this->appendCloneWarnings($result, $sourceContext);
        } catch (Throwable $e) {
            $this->logUsage($organizerId, $model, $keySource, $startedAt, $this->failureStatus($e), $this->redact($e->getMessage()));
            throw $this->normalizeError($e);
        }

        $this->logUsage(
            $organizerId,
            $model,
            $keySource,
            $startedAt,
            OcrUsageStatus::Success,
            null,
            $parsed['usage'],
        );

        return $result;
    }

    /**
     * @param  array<string, mixed>  $sourceContext
     */
    private function canCloneLocally(array $sourceContext): bool
    {
        return ($sourceContext['source_name'] ?? null) !== null
            && is_array($sourceContext['tournament'] ?? null)
            && $sourceContext['tournament'] !== [];
    }

    /**
     * @return array{
     *   tournament: array<string, mixed>,
     *   stages_blueprint: list<array<string, mixed>>,
     *   point_system: array<string, mixed>,
     *   teams_seed: list<array<string, mixed>>,
     *   source_name: ?string,
     *   warning: ?string,
     *   team_count: int,
     *   player_count: int,
     *   stage_count: int,
     *   round_count: int
     * }
     */
    private function resolveSourceContext(string $prompt, int $organizerId, OrganizerPlanSummaryDTO $plan): array
    {
        $empty = [
            'tournament' => [],
            'stages_blueprint' => [],
            'point_system' => [],
            'teams_seed' => [],
            'source_name' => null,
            'warning' => null,
            'team_count' => 0,
            'player_count' => 0,
            'stage_count' => 0,
            'round_count' => 0,
        ];

        $source = $this->sourceResolver->resolve($prompt, $organizerId);
        if ($source === null) {
            return $empty;
        }

        $maxTeams = $plan->maxTeams ?? (int) config('tournament_copilot.limits.max_seed_teams_fallback', 128);
        $maxPlayers = max(1, (int) ($source->max_players_per_team ?? 4));

        return $this->sourceCloneBuilder->build($source, $maxTeams, $maxPlayers);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $sourceContext
     * @return array<string, mixed>
     */
    private function mergeSourceIntoPayload(array $payload, array $sourceContext): array
    {
        if (($sourceContext['source_name'] ?? null) === null) {
            return $payload;
        }

        $aiTournament = is_array($payload['tournament'] ?? null) ? $payload['tournament'] : [];
        $sourceTournament = is_array($sourceContext['tournament'] ?? null) ? $sourceContext['tournament'] : [];

        $payload['tournament'] = array_merge($aiTournament, array_filter(
            $sourceTournament,
            static fn (mixed $value): bool => $value !== null && $value !== '',
        ));

        if (! empty($sourceContext['stages_blueprint']) && is_array($sourceContext['stages_blueprint'])) {
            $payload['stages_blueprint'] = $sourceContext['stages_blueprint'];
        }

        if (! empty($sourceContext['point_system']) && is_array($sourceContext['point_system'])) {
            $payload['point_system'] = $sourceContext['point_system'];
        }

        if (is_array($sourceContext['teams_seed'] ?? null)) {
            $payload['teams_seed'] = $sourceContext['teams_seed'];
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $sourceContext
     */
    private function appendCloneWarnings(TournamentCopilotResultDTO $result, array $sourceContext): TournamentCopilotResultDTO
    {
        if (($sourceContext['source_name'] ?? null) === null) {
            return $result;
        }

        $warnings = [
            "Cloned full format from \"{$sourceContext['source_name']}\": {$sourceContext['stage_count']} stage(s), {$sourceContext['round_count']} round(s), {$sourceContext['team_count']} team(s), {$sourceContext['player_count']} player(s).",
        ];
        if (! empty($sourceContext['warning'])) {
            $warnings[] = (string) $sourceContext['warning'];
        }

        return $result->withClone(
            $result->tournament,
            $result->stagesBlueprint,
            $result->pointSystem,
            $result->teamsSeed,
            $warnings,
        );
    }

    /**
     * @param  Collection<int, Game>  $games
     * @return array{payload: array<string, mixed>, usage: array{prompt: int, candidates: int, total: int}}
     */
    /**
     * @param  list<array<string, mixed>>  $sourceTeams
     */
    private function requestBlueprint(
        GenerateTournamentCopilotDTO $dto,
        Collection $games,
        OrganizerPlanSummaryDTO $plan,
        ?string $personalKey,
        string $model,
        int $organizerId,
        array $sourceTeams = [],
        ?string $sourceTournamentName = null,
    ): array {
        $this->aiUsageService->ensureGeminiAllowed($organizerId, $personalKey !== null, AiFeature::TournamentCopilot);

        $timeout = max(5, (int) config('tournament_copilot.request_timeout', 25));
        $previousTimeout = config('gemini.request_timeout');
        config(['gemini.request_timeout' => $timeout]);

        try {
            try {
                $client = $this->geminiClientFactory->make($personalKey);
            } catch (MissingApiKey) {
                throw new TournamentCopilotException(
                    'Google Gemini API key is not configured. Add your own key or set GEMINI_API_KEY in .env.',
                    422,
                );
            }
        } finally {
            config(['gemini.request_timeout' => $previousTimeout]);
        }

        $config = new GenerationConfig(
            temperature: (float) config('tournament_copilot.temperature', 0.2),
            responseMimeType: ResponseMimeType::APPLICATION_JSON,
        );

        $response = $client->generativeModel($model)
            ->withGenerationConfig($config)
            ->generateContent($this->promptBuilder->build($dto, $games, $plan, $sourceTeams, $sourceTournamentName));

        $usage = $response->usageMetadata;

        return [
            'payload' => $this->decodePayload($response->text()),
            'usage' => [
                'prompt' => (int) ($usage?->promptTokenCount ?? 0),
                'candidates' => (int) ($usage?->candidatesTokenCount ?? 0),
                'total' => (int) ($usage?->totalTokenCount ?? 0),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function decodePayload(string $rawJson): array
    {
        $clean = trim((string) preg_replace('/^```(?:json)?|```$/m', '', trim($rawJson)));
        $decoded = json_decode($clean, true);

        if (! is_array($decoded) || ! is_array($decoded['tournament'] ?? null)) {
            Log::warning('Tournament copilot returned unreadable JSON', [
                'preview' => mb_substr($rawJson, 0, 300),
            ]);

            throw new TournamentCopilotException('The copilot returned an unreadable setup. Please try again.', 422);
        }

        return $decoded;
    }

    private function resolvePersonalApiKey(int $organizerId): ?string
    {
        $organizer = $this->userRepository->findById($organizerId);
        if ($organizer === null || ! $organizer->hasGeminiApiKey()) {
            return null;
        }

        $key = trim((string) $organizer->gemini_api_key);

        return $key !== '' ? $key : null;
    }

    /**
     * @param  array{prompt: int, candidates: int, total: int}  $usage
     */
    private function logUsage(
        int $organizerId,
        string $model,
        string $keySource,
        float $startedAt,
        OcrUsageStatus $status,
        ?string $error,
        array $usage = ['prompt' => 0, 'candidates' => 0, 'total' => 0],
    ): void {
        $this->aiUsageService->recordScan(new LogOcrUsageDTO(
            userId: $organizerId,
            matchId: null,
            driver: OcrDriver::Gemini,
            model: $model,
            imagesCount: 0,
            promptTokens: $usage['prompt'],
            candidatesTokens: $usage['candidates'],
            totalTokens: $usage['total'],
            status: $status,
            errorMessage: $error !== null ? mb_substr($error, 0, 490) : null,
            durationMs: max(0, (int) round((microtime(true) - $startedAt) * 1000)),
            keySource: $keySource,
            feature: AiFeature::TournamentCopilot,
        ));
    }

    private function failureStatus(Throwable $e): OcrUsageStatus
    {
        $message = strtolower($e->getMessage());
        $limited = ($e instanceof MatchException && $e->getStatusCode() === 429)
            || ($e instanceof TournamentCopilotException && $e->getStatusCode() === 429)
            || str_contains($message, 'quota')
            || str_contains($message, 'rate limit')
            || str_contains($message, '429');

        return $limited ? OcrUsageStatus::RateLimited : OcrUsageStatus::Failed;
    }

    private function normalizeError(Throwable $e): Throwable
    {
        if ($e instanceof TournamentCopilotException || $e instanceof MatchException) {
            return $e;
        }

        return new TournamentCopilotException(
            'Google Gemini could not generate a setup: '.$this->redact($e->getMessage()),
            422,
        );
    }

    private function redact(string $message): string
    {
        $clean = preg_replace('/AIza[0-9A-Za-z_\-]{8,}/', '[redacted]', $message) ?? $message;

        return mb_substr($clean, 0, 300);
    }
}
