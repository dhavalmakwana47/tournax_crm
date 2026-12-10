<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use App\DTOs\ParseMatchResultsOcrDTO;
use App\Exceptions\MatchException;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Services\Ocr\Contracts\MatchScoreboardOcrDriverInterface;
use App\Services\Ocr\RosterIgnMatcher;

class MatchResultsOcrService
{
    public function __construct(
        private readonly MatchRepositoryInterface $matchRepository,
        private readonly MatchScoreboardOcrDriverInterface $ocrDriver,
        private readonly RosterIgnMatcher $rosterMatcher,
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

        $rosterPlayers = $this->rosterMatcher->buildRosterIndex($match);
        if ($rosterPlayers === []) {
            throw new MatchException('No slotted teams or players found in this match to match against screenshots.', 422);
        }

        $imagePaths = array_map(static fn ($file): string => $file->getRealPath() ?: $file->getPathname(), $dto->images);
        $ocrPages   = $this->ocrDriver->extractFromImages($imagePaths);

        return $this->assembleMatchDraft($ocrPages, $rosterPlayers, $dto->startingRank);
    }

    /**
     * @param list<array{image_index: int, lines: list<array{column: string, raw_text: string, ign_guess: string, finishes: ?int, detected_rank: ?int}>}> $ocrPages
     * @param list<array<string, mixed>> $rosterPlayers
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
            $state['warnings'][] = count($state['unmatchedLines']) . ' OCR line(s) could not be matched to a registered player IGN. Assign or verify them below.';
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
