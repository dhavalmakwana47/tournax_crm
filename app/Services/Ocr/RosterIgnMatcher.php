<?php

declare(strict_types=1);

namespace App\Services\Ocr;

use App\Models\GameMatch;

class RosterIgnMatcher
{
    private const MIN_SIMILARITY_PERCENT = 55.0;
    private const MIN_TOKEN_LENGTH = 3;
    private const AMBIGUITY_MARGIN = 5.0;
    private const AMBIGUITY_CONFIDENCE_CEILING = 85.0;

    /**
     * @return list<array{
     *   team_id: int,
     *   team_name: string,
     *   short_name: string,
     *   short_norm: string,
     *   player_id: int,
     *   player_name: string,
     *   norm: string,
     *   confused: string,
     *   core: string
     * }>
     */
    public function buildRosterIndex(GameMatch $match): array
    {
        $slottedTeams = $match->teams->filter(static fn ($team): bool => (int) ($team->pivot?->slot ?? 0) > 0);
        if ($slottedTeams->isEmpty() && $match->group !== null) {
            $slottedTeams = $match->group->teams;
        }

        $roster = [];
        foreach ($slottedTeams as $team) {
            $shortNorm = $this->normalizeText((string) ($team->short_name ?? ''));
            foreach ($team->players as $player) {
                $name     = (string) $player->name;
                $norm     = $this->normalizeText($name);
                $roster[] = [
                    'team_id'     => (int) $team->id,
                    'team_name'   => (string) $team->name,
                    'short_name'  => (string) ($team->short_name ?? ''),
                    'short_norm'  => $shortNorm,
                    'player_id'   => (int) $player->id,
                    'player_name' => $name,
                    'norm'        => $norm,
                    'confused'    => $this->normalizeConfusions($norm),
                    'core'        => $this->extractCoreStem($name),
                ];
            }
        }

        return $roster;
    }

    /**
     * @param list<array{team_id: int, team_name: string, short_name: string, short_norm: string, player_id: int, player_name: string, norm: string, confused: string, core: string}> $rosterPlayers
     * @param array<int, bool> $matchedPlayerIds
     * @return ?array{player: array<string, mixed>, confidence: int, ambiguous: bool, runner_up: ?string}
     */
    public function findBestMatch(string $ignGuess, array $rosterPlayers, array $matchedPlayerIds): ?array
    {
        $variants = $this->buildIgnVariants($ignGuess);
        if ($variants === []) {
            return null;
        }

        $bestPlayer  = null;
        $bestScore   = 0.0;
        $secondScore = 0.0;
        $runnerUp    = null;

        foreach ($rosterPlayers as $rosterPlayer) {
            if (isset($matchedPlayerIds[$rosterPlayer['player_id']])) {
                continue;
            }

            $score = $this->scoreVariantsAgainstPlayer($variants, $rosterPlayer);
            if ($score > $bestScore) {
                $secondScore = $bestScore;
                $runnerUp    = $bestPlayer['player_name'] ?? null;
                $bestScore   = $score;
                $bestPlayer  = $rosterPlayer;
            } elseif ($score > $secondScore) {
                $secondScore = $score;
                $runnerUp    = $rosterPlayer['player_name'];
            }
        }

        if ($bestPlayer === null || $bestScore < self::MIN_SIMILARITY_PERCENT) {
            return null;
        }

        $margin      = $bestScore - $secondScore;
        $isAmbiguous = $runnerUp !== null && (
            ($bestScore < 95.0 && $margin < 2.0)
            || ($bestScore < self::AMBIGUITY_CONFIDENCE_CEILING && $margin < self::AMBIGUITY_MARGIN)
        );

        return [
            'player'     => $bestPlayer,
            'confidence' => (int) round(min(100.0, $bestScore)),
            'ambiguous'  => $isAmbiguous,
            'runner_up'  => $isAmbiguous ? $runnerUp : null,
        ];
    }

    /**
     * @return list<array{norm: string, confused: string}>
     */
    private function buildIgnVariants(string $ignGuess): array
    {
        $stripped = trim((string) preg_replace('/^(?:["\'”`‘’~.*]+|\d(?=[A-Z]{2,}))\s*/u', '', trim($ignGuess)));
        $stripped = trim((string) preg_replace('/[\s"\'”`‘’]+$/u', '', $stripped));
        $trimmedTail = trim((string) preg_replace('/\s+(?:[a-z]{1,2}|[0-9])$/', '', $stripped));

        $rawCandidates = array_unique(array_filter([$ignGuess, $stripped, $trimmedTail, $this->extractCoreRaw($stripped)]));
        $variants      = [];

        foreach ($rawCandidates as $candidate) {
            $norm = $this->normalizeText($candidate);
            if (strlen($norm) < self::MIN_TOKEN_LENGTH) {
                continue;
            }
            $variants[$norm] = [
                'norm'     => $norm,
                'confused' => $this->normalizeConfusions($norm),
            ];
        }

        return array_values($variants);
    }

    /**
     * @param list<array{norm: string, confused: string}> $variants
     * @param array<string, mixed> $player
     */
    private function scoreVariantsAgainstPlayer(array $variants, array $player): float
    {
        $best      = 0.0;
        $shortNorm = (string) ($player['short_norm'] ?? '');

        foreach ($variants as $variant) {
            $score = $this->scorePair($variant['norm'], $variant['confused'], (string) $player['norm'], (string) $player['confused']);

            if ($player['core'] !== '' && $player['core'] !== $player['norm']) {
                $coreScore = $this->scorePair(
                    $variant['norm'],
                    $variant['confused'],
                    (string) $player['core'],
                    $this->normalizeConfusions((string) $player['core']),
                );
                $score = max($score, $coreScore * 0.96);
            }

            if (strlen($shortNorm) >= 2 && str_contains($variant['confused'], $this->normalizeConfusions($shortNorm))) {
                $score = min(99.0, $score + 5.0);
            }

            $best = max($best, $score);
        }

        return $best;
    }

    private function scorePair(string $ocrNorm, string $ocrConfused, string $targetNorm, string $targetConfused): float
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
            return 74.0 + ($ratio * 20.0);
        }

        similar_text($ocrNorm, $targetNorm, $rawPct);
        similar_text($ocrConfused, $targetConfused, $confusedPct);

        $levPct = $this->levenshteinPercent($ocrConfused, $targetConfused);
        $seqPct = $this->subsequenceScore($targetConfused, $ocrConfused);

        return max((float) $rawPct, (float) $confusedPct, $levPct, $seqPct);
    }

    private function subsequenceScore(string $needle, string $haystack): float
    {
        $nLen = strlen($needle);
        $hLen = strlen($haystack);
        if ($nLen < 5 || $hLen < $nLen) {
            return 0.0;
        }

        $ratio = $nLen / $hLen;
        if ($ratio < 0.50) {
            return 0.0;
        }

        $ni = 0;
        for ($hi = 0; $hi < $hLen && $ni < $nLen; $hi++) {
            if ($needle[$ni] === $haystack[$hi]) {
                $ni++;
            }
        }

        return $ni === $nLen ? (68.0 + ($ratio * 24.0)) : 0.0;
    }

    private function levenshteinPercent(string $a, string $b): float
    {
        $maxLen = max(strlen($a), strlen($b));
        if ($maxLen === 0 || $maxLen > 255) {
            return 0.0;
        }

        $dist = levenshtein($a, $b);

        return max(0.0, (1.0 - ($dist / $maxLen)) * 100.0);
    }

    private function extractCoreStem(string $raw): string
    {
        return $this->normalizeText($this->extractCoreRaw($raw));
    }

    private function extractCoreRaw(string $raw): string
    {
        $parts = preg_split('/[^a-zA-Z0-9]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $best  = '';
        foreach ($parts as $part) {
            if (strlen($part) > strlen($best)) {
                $best = $part;
            }
        }

        return strlen($best) >= 4 ? $best : $raw;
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
}
