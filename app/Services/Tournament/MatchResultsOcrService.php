<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use App\DTOs\Ocr\LogOcrUsageDTO;
use App\DTOs\ParseMatchResultsOcrDTO;
use App\Enums\OcrDriver;
use App\Enums\OcrUsageStatus;
use App\Exceptions\MatchException;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Admin\AiUsageService;
use App\Services\Ocr\Contracts\MatchScoreboardOcrDriverInterface;
use App\Services\Ocr\GeminiScoreboardOcrDriver;
use App\Services\Ocr\OcrDriverManager;
use App\Services\Ocr\RosterIgnMatcher;
use Throwable;

class MatchResultsOcrService
{
    public function __construct(
        private readonly MatchRepositoryInterface $matchRepository,
        private readonly MatchScoreboardOcrDriverInterface $ocrDriver,
        private readonly RosterIgnMatcher $rosterMatcher,
        private readonly OcrDriverManager $driverManager,
        private readonly AiUsageService $aiUsageService,
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function parse(ParseMatchResultsOcrDTO $dto): array
    {
        $imagePaths = array_map(
            static fn ($file): string => $file->getRealPath() ?: $file->getPathname(),
            $dto->images,
        );

        return $this->parseFromPaths(
            matchId:      $dto->matchId,
            organizerId:  $dto->organizerId,
            imagePaths:   $imagePaths,
            startingRank: $dto->startingRank,
            driverType:   $dto->driver,
        );
    }

    /**
     * @param  list<string>  $imagePaths
     * @return array<string, mixed>
     */
    public function parseFromPaths(
        int $matchId,
        int $organizerId,
        array $imagePaths,
        int $startingRank = 1,
        OcrDriver $driverType = OcrDriver::Tesseract,
    ): array {
        $match = $this->matchRepository->findWithResultRelations($matchId);

        if (! \App\Support\OrganizerMatchAuthorization::ownsByUserId($match, $organizerId)) {
            throw new MatchException('Unauthorized access to this match.', 403);
        }

        if ($imagePaths === []) {
            throw new MatchException('No valid screenshot paths available to scan.', 422);
        }

        $rosterPlayers = $this->rosterMatcher->buildRosterIndex($match);
        if ($rosterPlayers === []) {
            throw new MatchException('No slotted teams or players found in this match to match against screenshots.', 422);
        }

        $startedAt   = microtime(true);
        $modelName   = $this->resolveModelLabel($driverType);
        $personalKey = $driverType === OcrDriver::Gemini ? $this->resolvePersonalApiKey($organizerId) : null;
        $keySource   = $personalKey !== null ? 'personal' : 'system';

        try {
            if ($driverType === OcrDriver::Gemini) {
                $this->aiUsageService->ensureGeminiAllowed($organizerId, $personalKey !== null);
            }

            $driver   = $this->resolveDriver($driverType);
            $ocrPages = $driver->extractFromImages($imagePaths, [
                'roster_names' => array_column($rosterPlayers, 'player_name'),
                'api_key'      => $personalKey,
            ]);
        } catch (Throwable $e) {
            $this->logFailure($matchId, $organizerId, $driverType, $modelName, $keySource, count($imagePaths), $startedAt, $e);
            throw $e;
        }

        $tokens = $this->sumPageTokens($ocrPages);
        $this->aiUsageService->recordScan(new LogOcrUsageDTO(
            userId:           $organizerId,
            matchId:          $matchId,
            driver:           $driverType,
            model:            $modelName,
            imagesCount:      count($imagePaths),
            promptTokens:     $tokens['prompt'],
            candidatesTokens: $tokens['candidates'],
            totalTokens:      $tokens['total'],
            status:           OcrUsageStatus::Success,
            durationMs:       $this->elapsedMs($startedAt),
            keySource:        $keySource,
        ));

        return $this->assembleMatchDraft($ocrPages, $rosterPlayers, $startingRank, $driverType, $keySource);
    }

    private function resolvePersonalApiKey(int $organizerId): ?string
    {
        $organizer = $this->userRepository->findById($organizerId);
        if ($organizer === null || ! $organizer->hasGeminiApiKey()) {
            return null;
        }

        return trim((string) $organizer->gemini_api_key);
    }

    private function resolveModelLabel(OcrDriver $driver): string
    {
        return $driver === OcrDriver::Gemini
            ? (string) config('services.ocr.gemini_model', 'gemini-3.5-flash-lite')
            : 'tesseract';
    }

    /**
     * @param list<array<string, mixed>> $ocrPages
     * @return array{prompt: int, candidates: int, total: int}
     */
    private function sumPageTokens(array $ocrPages): array
    {
        $prompt = 0;
        $cand   = 0;
        $total  = 0;

        foreach ($ocrPages as $page) {
            $usage = $page['usage'] ?? null;
            if (! is_array($usage)) {
                continue;
            }
            $prompt += (int) ($usage['prompt_tokens'] ?? 0);
            $cand   += (int) ($usage['candidates_tokens'] ?? 0);
            $total  += (int) ($usage['total_tokens'] ?? 0);
        }

        return ['prompt' => $prompt, 'candidates' => $cand, 'total' => $total];
    }

    private function logFailure(
        int $matchId,
        int $organizerId,
        OcrDriver $driver,
        string $modelName,
        string $keySource,
        int $imageCount,
        float $startedAt,
        Throwable $e,
    ): void {
        $msg       = strtolower($e->getMessage());
        $isLimited = ($e instanceof MatchException && $e->getStatusCode() === 429)
            || str_contains($msg, 'quota')
            || str_contains($msg, 'rate limit')
            || str_contains($msg, 'resource_exhausted')
            || str_contains($msg, '429');

        $this->aiUsageService->recordScan(new LogOcrUsageDTO(
            userId:           $organizerId,
            matchId:          $matchId,
            driver:           $driver,
            model:            $modelName,
            imagesCount:      $imageCount,
            promptTokens:     0,
            candidatesTokens: 0,
            totalTokens:      0,
            status:           $isLimited ? OcrUsageStatus::RateLimited : OcrUsageStatus::Failed,
            errorMessage:     $e->getMessage(),
            durationMs:       $this->elapsedMs($startedAt),
            keySource:        $keySource,
        ));
    }

    private function elapsedMs(float $startedAt): int
    {
        return max(0, (int) round((microtime(true) - $startedAt) * 1000));
    }

    private function resolveDriver(OcrDriver $requested): MatchScoreboardOcrDriverInterface
    {
        if ($requested === OcrDriver::Gemini) {
            return $this->driverManager->resolve(OcrDriver::Gemini);
        }

        if ($this->ocrDriver instanceof GeminiScoreboardOcrDriver) {
            return $this->driverManager->resolve(OcrDriver::Tesseract);
        }

        return $this->ocrDriver;
    }

    /**
     * @param list<array{image_index: int, lines: list<array{column: string, raw_text: string, ign_guess: string, finishes: ?int, detected_rank: ?int}>}> $ocrPages
     * @param list<array<string, mixed>> $rosterPlayers
     * @return array<string, mixed>
     */
    private function assembleMatchDraft(array $ocrPages, array $rosterPlayers, int $startingRank, OcrDriver $engine, string $keySource): array
    {
        $state = [
            'matchedTeams'     => [],
            'matchedPlayerIds' => [],
            'unmatchedLines'   => [],
            'warnings'         => [],
            'linesExtracted'   => 0,
            'nextRank'         => $startingRank,
            'startingRank'     => $startingRank,
            'lastTeamId'       => null,
            'explicitRanks'    => [],
        ];

        foreach ($ocrPages as $page) {
            $this->processPage((int) $page['image_index'], $page['lines'], $rosterPlayers, $state);
        }

        $teamsList = array_values($state['matchedTeams']);
        usort($teamsList, static fn (array $a, array $b): int => $a['rank'] <=> $b['rank']);

        if ($state['unmatchedLines'] !== []) {
            $state['warnings'][] = count($state['unmatchedLines']) . ' OCR line(s) could not be matched to a registered player IGN. Assign or verify them below.';
        }

        return [
            'matched_teams'   => $teamsList,
            'unmatched_lines' => $state['unmatchedLines'],
            'warnings'        => array_values(array_unique($state['warnings'])),
            'stats'           => [
                'engine'          => $engine->value,
                'key_source'      => $keySource,
                'images_scanned'  => count($ocrPages),
                'lines_extracted' => $state['linesExtracted'],
                'teams_matched'   => count($teamsList),
                'players_matched' => count($state['matchedPlayerIds']),
                'unmatched_count' => count($state['unmatchedLines']),
            ],
        ];
    }

    /**
     * @param list<array{column: string, raw_text: string, ign_guess: string, finishes: ?int, detected_rank: ?int}> $lines
     * @param list<array<string, mixed>> $rosterPlayers
     * @param array<string, mixed> $state
     */
    private function processPage(int $imageIndex, array $lines, array $rosterPlayers, array &$state): void
    {
        $lastColumn  = null;
        $pendingRank = null;

        foreach ($lines as $line) {
            $state['linesExtracted']++;

            if ($lastColumn !== $line['column']) {
                $lastColumn  = $line['column'];
                $pendingRank = null;
            }

            $pendingRank = $line['detected_rank'] ?? $pendingRank;
            $candidate   = $this->rosterMatcher->findBestMatch($line['ign_guess'], $rosterPlayers, $state['matchedPlayerIds']);

            if ($candidate === null) {
                $state['unmatchedLines'][] = $this->formatUnmatchedLine($imageIndex, $line);
                continue;
            }

            $this->recordMatchedPlayer($candidate, $line, $pendingRank, $state);
        }
    }

    /**
     * @param array{player: array<string, mixed>, confidence: int, ambiguous: bool, runner_up: ?string} $candidate
     * @param array{column: string, raw_text: string, ign_guess: string, finishes: ?int, detected_rank: ?int} $line
     * @param array<string, mixed> $state
     */
    private function recordMatchedPlayer(array $candidate, array $line, ?int &$pendingRank, array &$state): void
    {
        $player   = $candidate['player'];
        $teamId   = (int) $player['team_id'];
        $playerId = (int) $player['player_id'];
        $state['matchedPlayerIds'][$playerId] = true;

        $this->ensureTeamInitialized($player, $pendingRank, $state);
        $state['lastTeamId'] = $teamId;
        $kills               = max(0, (int) ($line['finishes'] ?? 0));

        if ($line['finishes'] === null) {
            $state['warnings'][] = "Could not read finish count for {$player['player_name']} ({$player['team_name']}); defaulted to 0.";
        }

        if ($candidate['ambiguous'] && $candidate['runner_up'] !== null) {
            $state['warnings'][] = "Close match: \"{$line['ign_guess']}\" matched {$player['player_name']} ({$candidate['confidence']}%) vs {$candidate['runner_up']}. Please verify.";
        }

        $state['matchedTeams'][$teamId]['kills']     += $kills;
        $state['matchedTeams'][$teamId]['players'][]  = [
            'player_id'    => $playerId,
            'name'         => (string) $player['player_name'],
            'kills'        => $kills,
            'matched_from' => $line['ign_guess'],
            'confidence'   => $candidate['confidence'],
            'ambiguous'    => $candidate['ambiguous'],
        ];
    }

    /**
     * @param array<string, mixed> $player
     * @param array<string, mixed> $state
     */
    private function ensureTeamInitialized(array $player, ?int &$pendingRank, array &$state): void
    {
        $teamId       = (int) $player['team_id'];
        $startingRank = (int) $state['startingRank'];

        if (! isset($state['matchedTeams'][$teamId])) {
            $validRank = $pendingRank !== null && $pendingRank >= $startingRank && $pendingRank <= 100;
            $rank      = $validRank ? (int) $pendingRank : (int) $state['nextRank'];

            $state['nextRank']               = max((int) $state['nextRank'], $rank + 1);
            $state['explicitRanks'][$teamId] = $validRank;
            $state['matchedTeams'][$teamId]  = [
                'team_id'    => $teamId,
                'team_name'  => (string) $player['team_name'],
                'short_name' => (string) $player['short_name'],
                'rank'       => $rank,
                'kills'      => 0,
                'players'    => [],
            ];
            $pendingRank = null;
            return;
        }

        // BGMI places rank numbers vertically centered near row 2 of each squad card.
        if ($state['lastTeamId'] === $teamId && $pendingRank !== null && ! ($state['explicitRanks'][$teamId] ?? false)) {
            if ($pendingRank >= $startingRank && $pendingRank <= 100) {
                $state['matchedTeams'][$teamId]['rank'] = $pendingRank;
                $state['nextRank']                      = max((int) $state['nextRank'], $pendingRank + 1);
                $state['explicitRanks'][$teamId]        = true;
            }
            $pendingRank = null;
        }
    }

    /**
     * @param array{column: string, raw_text: string, ign_guess: string, finishes: ?int, detected_rank: ?int} $line
     * @return array{image_index: int, column: string, raw_text: string, ign_guess: string, finishes: ?int, detected_rank: ?int}
     */
    private function formatUnmatchedLine(int $imageIndex, array $line): array
    {
        return [
            'image_index'   => $imageIndex,
            'column'        => $line['column'],
            'raw_text'      => $line['raw_text'],
            'ign_guess'     => $line['ign_guess'],
            'finishes'      => $line['finishes'],
            'detected_rank' => $line['detected_rank'],
        ];
    }
}
