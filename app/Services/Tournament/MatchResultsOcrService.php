<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use App\DTOs\ParseMatchResultsOcrDTO;
use App\Exceptions\MatchException;
use App\Models\GameMatch;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Services\Ocr\Contracts\MatchScoreboardOcrDriverInterface;

class MatchResultsOcrService
{
    private const MIN_SIMILARITY_PERCENT = 55.0;
    private const MIN_TOKEN_LENGTH = 3;

    public function __construct(
        private readonly MatchRepositoryInterface $matchRepository,
        private readonly MatchScoreboardOcrDriverInterface $ocrDriver,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function parse(ParseMatchResultsOcrDTO $dto): array
    {
        $match = $this->matchRepository->findWithResultRelations($dto->matchId);

        if ((int) $match->group?->round?->stage?->tournament?->created_by !== $dto->organizerId) {
            throw new MatchException('Unauthorized access to this match.', 403);
        }

        $rosterPlayers = $this->buildRosterIndex($match);
        if ($rosterPlayers === []) {
            throw new MatchException('No slotted teams or players found in this match to match against screenshots.', 422);
        }

        $imagePaths = array_map(static fn ($file): string => $file->getRealPath() ?: $file->getPathname(), $dto->images);
        $ocrPages   = $this->ocrDriver->extractFromImages($imagePaths);

        return $this->assembleMatchDraft($ocrPages, $rosterPlayers, $dto->startingRank);
    }

    /**
     * @return list<array{team_id: int, team_name: string, short_name: string, player_id: int, player_name: string, norm: string, confused: string}>
     */
    private function buildRosterIndex(GameMatch $match): array
    {
        $slottedTeams = $match->teams->filter(static fn ($team): bool => (int) ($team->pivot?->slot ?? 0) > 0);
        if ($slottedTeams->isEmpty() && $match->group !== null) {
            $slottedTeams = $match->group->teams;
        }

        $roster = [];
        foreach ($slottedTeams as $team) {
            foreach ($team->players as $player) {
                $norm     = $this->normalizeText((string) $player->name);
                $roster[] = [
                    'team_id'     => (int) $team->id,
                    'team_name'   => (string) $team->name,
                    'short_name'  => (string) ($team->short_name ?? ''),
                    'player_id'   => (int) $player->id,
                    'player_name' => (string) $player->name,
                    'norm'        => $norm,
                    'confused'    => $this->normalizeConfusions($norm),
                ];
            }
        }

        return $roster;
    }

    /**
     * @param list<array{image_index: int, lines: list<array{column: string, raw_text: string, ign_guess: string, finishes: ?int, detected_rank: ?int}>}> $ocrPages
     * @param list<array{team_id: int, team_name: string, short_name: string, player_id: int, player_name: string, norm: string, confused: string}> $rosterPlayers
     * @return array<string, mixed>
     */
    private function assembleMatchDraft(array $ocrPages, array $rosterPlayers, int $startingRank): array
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
            $state['warnings'][] = count($state['unmatchedLines']) . ' OCR line(s) could not be matched to a registered player IGN. Please verify missing rows below.';
        }

        return [
            'matched_teams'   => $teamsList,
            'unmatched_lines' => $state['unmatchedLines'],
            'warnings'        => array_values(array_unique($state['warnings'])),
            'stats'           => [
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
     * @param list<array{team_id: int, team_name: string, short_name: string, player_id: int, player_name: string, norm: string, confused: string}> $rosterPlayers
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
            $candidate   = $this->findBestPlayerMatch($line['ign_guess'], $rosterPlayers, $state['matchedPlayerIds']);

            if ($candidate === null) {
                $state['unmatchedLines'][] = $this->formatUnmatchedLine($imageIndex, $line);
                continue;
            }

            $this->recordMatchedPlayer($candidate, $line, $pendingRank, $state);
        }
    }

    /**
     * @param array{player: array{team_id: int, team_name: string, short_name: string, player_id: int, player_name: string, norm: string, confused: string}, confidence: int} $candidate
     * @param array{column: string, raw_text: string, ign_guess: string, finishes: ?int, detected_rank: ?int} $line
     * @param array<string, mixed> $state
     */
    private function recordMatchedPlayer(array $candidate, array $line, ?int &$pendingRank, array &$state): void
    {
        $player   = $candidate['player'];
        $teamId   = $player['team_id'];
        $playerId = $player['player_id'];
        $state['matchedPlayerIds'][$playerId] = true;

        $this->ensureTeamInitialized($player, $pendingRank, $state);
        $state['lastTeamId'] = $teamId;
        $kills               = max(0, (int) ($line['finishes'] ?? 0));

        if ($line['finishes'] === null) {
            $state['warnings'][] = "Could not read finish count for {$player['player_name']} ({$player['team_name']}); defaulted to 0.";
        }

        $state['matchedTeams'][$teamId]['kills']     += $kills;
        $state['matchedTeams'][$teamId]['players'][]  = [
            'player_id'    => $playerId,
            'name'         => $player['player_name'],
            'kills'        => $kills,
            'matched_from' => $line['ign_guess'],
            'confidence'   => $candidate['confidence'],
        ];
    }

    /**
     * @param array{team_id: int, team_name: string, short_name: string, player_id: int, player_name: string, norm: string, confused: string} $player
     * @param array<string, mixed> $state
     */
    private function ensureTeamInitialized(array $player, ?int &$pendingRank, array &$state): void
    {
        $teamId       = $player['team_id'];
        $startingRank = $state['startingRank'];

        if (! isset($state['matchedTeams'][$teamId])) {
            $validRank = $pendingRank !== null && $pendingRank >= $startingRank && $pendingRank <= 100;
            $rank      = $validRank ? (int) $pendingRank : $state['nextRank'];

            $state['nextRank']               = max($state['nextRank'], $rank + 1);
            $state['explicitRanks'][$teamId] = $validRank;
            $state['matchedTeams'][$teamId]  = [
                'team_id'    => $teamId,
                'team_name'  => $player['team_name'],
                'short_name' => $player['short_name'],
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
                $state['nextRank']                      = max($state['nextRank'], $pendingRank + 1);
                $state['explicitRanks'][$teamId]        = true;
            }
            $pendingRank = null;
        }
    }

    /**
     * @param list<array{team_id: int, team_name: string, short_name: string, player_id: int, player_name: string, norm: string, confused: string}> $rosterPlayers
     * @param array<int, bool> $matchedPlayerIds
     * @return ?array{player: array{team_id: int, team_name: string, short_name: string, player_id: int, player_name: string, norm: string, confused: string}, confidence: int}
     */
    private function findBestPlayerMatch(string $ignGuess, array $rosterPlayers, array $matchedPlayerIds): ?array
    {
        $ocrNorm     = $this->normalizeText($ignGuess);
        $ocrConfused = $this->normalizeConfusions($ocrNorm);

        if (strlen($ocrNorm) < self::MIN_TOKEN_LENGTH) {
            return null;
        }

        $bestPlayer = null;
        $bestScore  = 0.0;

        foreach ($rosterPlayers as $rosterPlayer) {
            if (isset($matchedPlayerIds[$rosterPlayer['player_id']])) {
                continue;
            }

            $score = $this->scoreMatch($ocrNorm, $ocrConfused, $rosterPlayer['norm'], $rosterPlayer['confused']);
            if ($score > $bestScore) {
                $bestScore  = $score;
                $bestPlayer = $rosterPlayer;
            }
        }

        if ($bestPlayer === null || $bestScore < self::MIN_SIMILARITY_PERCENT) {
            return null;
        }

        return [
            'player'     => $bestPlayer,
            'confidence' => (int) round(min(100.0, $bestScore)),
        ];
    }

    private function scoreMatch(string $ocrNorm, string $ocrConfused, string $targetNorm, string $targetConfused): float
    {
        if ($targetNorm === '') {
            return 0.0;
        }

        if ($ocrNorm === $targetNorm) {
            return 100.0;
        }

        if ($ocrConfused === $targetConfused) {
            return 96.0;
        }

        if (strlen($targetNorm) >= 4 && (str_contains($ocrConfused, $targetConfused) || str_contains($targetConfused, $ocrConfused))) {
            $ratio = min(strlen($ocrConfused), strlen($targetConfused)) / max(1, max(strlen($ocrConfused), strlen($targetConfused)));

            return 72.0 + ($ratio * 20.0);
        }

        similar_text($ocrNorm, $targetNorm, $rawPct);
        similar_text($ocrConfused, $targetConfused, $confusedPct);

        return max((float) $rawPct, (float) $confusedPct);
    }

    private function normalizeText(string $value): string
    {
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        $base  = is_string($ascii) && $ascii !== '' ? $ascii : $value;

        return (string) preg_replace('/[^a-z0-9]+/', '', strtolower($base));
    }

    private function normalizeConfusions(string $normalized): string
    {
        return strtr($normalized, [
            '0' => 'o',
            '1' => 'i',
            'l' => 'i',
            '5' => 's',
            '8' => 'b',
        ]);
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
