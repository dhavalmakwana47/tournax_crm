<?php

declare(strict_types=1);

namespace App\Services\Ocr;

use Illuminate\Support\Facades\Log;
use thiagoalessio\TesseractOCR\TesseractOCR;
use Throwable;

class PubgSummaryOcrParser
{
    public function __construct(
        private readonly ScoreboardImagePreprocessor $preprocessor,
    ) {}

    /**
     * Attempt to parse a PUBG Mobile / BGMI personal squad match result summary table.
     *
     * @return ?list<array{column: string, raw_text: string, ign_guess: string, finishes: ?int, detected_rank: ?int}>
     */
    public function tryParse(string $imagePath, string $binary, string $language): ?array
    {
        $probes = $this->preprocessor->prepareSummaryProbeImages($imagePath);

        try {
            $headerTsv = $this->runTesseract($probes['header_png'], $binary, $language, 6, true);
            $bounds    = $this->detectSummaryHeaderBounds($headerTsv, $probes);
            if ($bounds === null) {
                return null;
            }

            $rankText    = $this->runTesseract($probes['rank_png'], $binary, $language, 7, false);
            $summaryRank = $this->extractSummaryRank($rankText);
        } finally {
            @unlink($probes['header_png']);
            @unlink($probes['rank_png']);
        }

        $columns = $this->preprocessor->prepareSummaryTableColumns($imagePath, $bounds);

        try {
            $playersTsv = $this->runTesseract($columns['players_png'], $binary, $language, 6, true);
            $elimsTsv   = $this->runTesseract($columns['elims_png'], $binary, $language, 6, true);
        } finally {
            @unlink($columns['players_png']);
            @unlink($columns['elims_png']);
        }

        return $this->pairSummaryColumns($playersTsv, $elimsTsv, $summaryRank, $probes['height']);
    }

    /**
     * @param array{width: int, height: int, header_x: int, header_y: int} $probes
     * @return ?array{player_x: int, player_w: int, elim_x: int, elim_w: int, body_y: int, body_h: int}
     */
    private function detectSummaryHeaderBounds(string $headerTsv, array $probes): ?array
    {
        $words      = $this->parseTsvWords($headerTsv, $probes['header_x'], $probes['header_y'], 3);
        $playerBox  = $this->findHeaderBox($words, ['player', 'layer'], 75.0);
        $elimBox    = $this->findHeaderBox($words, ['eliminations', 'elimination', 'finishes', 'kills'], 64.0);
        $statBox    = $this->findHeaderBox($words, ['assists', 'damage', 'survived', 'rescue', 'rating'], 70.0);

        if ($elimBox === null || ($playerBox === null && $statBox === null)) {
            return null;
        }

        $w           = $probes['width'];
        $h           = $probes['height'];
        $headerBottom = $elimBox['y_max'];
        if ($playerBox !== null) {
            $headerBottom = max($headerBottom, $playerBox['y_max']);
        }

        $playerStart = $playerBox !== null
            ? $playerBox['x_min'] + (int) round($w * 0.012)
            : (int) round($w * 0.23);

        $playerEnd = (int) round($playerStart + ($w * 0.125));
        $elimX     = max(0, $elimBox['x_min'] - 4);
        $elimW     = max((int) round($w * 0.055), ($elimBox['x_max'] - $elimBox['x_min']) + 8);
        $bodyY     = $headerBottom + 2;
        $bodyH     = min($h - $bodyY, (int) round($h * 0.32));

        return [
            'player_x' => $playerStart,
            'player_w' => max(60, min($elimX - $playerStart - 16, $playerEnd - $playerStart)),
            'elim_x'   => $elimX,
            'elim_w'   => $elimW,
            'body_y'   => $bodyY,
            'body_h'   => max(40, $bodyH),
        ];
    }

    /**
     * @param list<array{line_key: string, text: string, x_min: int, x_max: int, y_max: int, y_center: float}> $words
     * @param list<string> $targets
     * @return ?array{x_min: int, x_max: int, y_max: int}
     */
    private function findHeaderBox(array $words, array $targets, float $minPercent): ?array
    {
        $bestWord  = null;
        $bestScore = 0.0;

        foreach ($words as $word) {
            $norm = preg_replace('/[^a-z]/', '', strtolower($word['text'])) ?? '';
            if (strlen($norm) < 4) {
                continue;
            }

            foreach ($targets as $target) {
                if ($norm === $target || str_contains($norm, $target)) {
                    return ['x_min' => $word['x_min'], 'x_max' => $word['x_max'], 'y_max' => $word['y_max']];
                }
                similar_text($norm, $target, $pct);
                if ($pct > $bestScore) {
                    $bestScore = (float) $pct;
                    $bestWord  = $word;
                }
            }
        }

        if ($bestWord === null || $bestScore < $minPercent) {
            return null;
        }

        return ['x_min' => $bestWord['x_min'], 'x_max' => $bestWord['x_max'], 'y_max' => $bestWord['y_max']];
    }

    /**
     * @return list<array{column: string, raw_text: string, ign_guess: string, finishes: ?int, detected_rank: ?int}>
     */
    private function pairSummaryColumns(string $playersTsv, string $elimsTsv, ?int $summaryRank, int $imgHeight): array
    {
        $playerLines = $this->groupTsvLines($this->parseTsvWords($playersTsv, 0, 0, 1));
        $elimLines   = $this->groupTsvLines($this->parseTsvWords($elimsTsv, 0, 0, 1));

        $playerLines = array_values(array_filter(
            $playerLines,
            static fn (array $line): bool => strlen(preg_replace('/[^a-zA-Z0-9]/', '', $line['text']) ?? '') >= 3,
        ));

        $tolerance  = max(45.0, $imgHeight * 0.12); // scaled 3x coordinates
        $usedElims  = [];
        $rows       = [];

        foreach ($playerLines as $idx => $pLine) {
            $matchedElimIdx = $this->findClosestElimIndex($pLine['y_center'], $elimLines, $usedElims, $tolerance);
            if ($matchedElimIdx === null && isset($elimLines[$idx]) && ! isset($usedElims[$idx]) && count($playerLines) === count($elimLines)) {
                $matchedElimIdx = $idx;
            }

            $finishes = null;
            if ($matchedElimIdx !== null) {
                $usedElims[$matchedElimIdx] = true;
                $finishes = $this->parseElimToken($elimLines[$matchedElimIdx]['text']);
            }

            $ignGuess = $this->cleanSummaryIgn($pLine['text']);
            $rows[]   = [
                'column'        => 'summary',
                'raw_text'      => trim($ignGuess . ($finishes !== null ? " {$finishes} eliminations" : '')),
                'ign_guess'     => $ignGuess !== '' ? $ignGuess : $pLine['text'],
                'finishes'      => $finishes,
                'detected_rank' => $idx === 0 ? $summaryRank : null,
            ];
        }

        return $rows;
    }

    private function cleanSummaryIgn(string $raw): string
    {
        $clean = trim((string) preg_replace('/^(?:["\'”`‘’.*]+|\d(?=[A-Z]{2,})|[^a-zA-Z0-9]{1,2})\s*/u', '', trim($raw)));
        $clean = trim((string) preg_replace('/\s*(?:["\'”`‘’]+|\s[0-9a-z])$/u', '', $clean));

        return $clean !== '' ? $clean : trim($raw);
    }

    /**
     * @param list<array{text: string, y_center: float}> $elimLines
     * @param array<int, bool> $usedElims
     */
    private function findClosestElimIndex(float $targetY, array $elimLines, array $usedElims, float $tolerance): ?int
    {
        $bestIdx  = null;
        $bestDist = $tolerance + 1.0;

        foreach ($elimLines as $idx => $eLine) {
            if (isset($usedElims[$idx])) {
                continue;
            }
            $dist = abs($targetY - $eLine['y_center']);
            if ($dist <= $tolerance && $dist < $bestDist) {
                $bestDist = $dist;
                $bestIdx  = $idx;
            }
        }

        return $bestIdx;
    }

    private function extractSummaryRank(string $rankText): ?int
    {
        if (preg_match('/#?\s*(\d{1,2})\s*(?:\/\s*\d{1,3})?/', trim($rankText), $m)) {
            $rank = (int) $m[1];
            return ($rank >= 1 && $rank <= 100) ? $rank : null;
        }

        return null;
    }

    private function parseElimToken(string $raw): ?int
    {
        $token = preg_replace('/\s+/', '', trim($raw)) ?? '';
        $mapped = strtr($token, [
            'q' => '9', 'g' => '9',
            'I' => '1', 'l' => '1', 'i' => '1', '|' => '1', '[' => '1', ']' => '1',
            'B' => '8',
            'Z' => '2', 'z' => '2',
            'S' => '5', 's' => '5',
            'O' => '0', 'o' => '0', 'D' => '0',
        ]);

        if (preg_match('/^\d{1,2}$/', $mapped)) {
            return (int) $mapped;
        }

        return null;
    }

    /**
     * @return list<array{line_key: string, text: string, x_min: int, x_max: int, y_max: int, y_center: float}>
     */
    private function parseTsvWords(string $tsv, int $offsetX, int $offsetY, int $scale): array
    {
        $words = [];
        $lines = preg_split('/\R+/', trim($tsv)) ?: [];

        foreach ($lines as $line) {
            $cols = explode("\t", $line);
            if (count($cols) < 12 || ! is_numeric($cols[6])) {
                continue;
            }
            $text = trim($cols[11]);
            if ($text === '') {
                continue;
            }

            $xMin = $offsetX + (int) round(((int) $cols[6]) / $scale);
            $yMin = $offsetY + (int) round(((int) $cols[7]) / $scale);
            $w    = (int) round(((int) $cols[8]) / $scale);
            $h    = (int) round(((int) $cols[9]) / $scale);

            $words[] = [
                'line_key' => "{$cols[2]}-{$cols[3]}-{$cols[4]}",
                'text'     => $text,
                'x_min'    => $xMin,
                'x_max'    => $xMin + $w,
                'y_max'    => $yMin + $h,
                'y_center' => $yMin + ($h / 2.0),
            ];
        }

        return $words;
    }

    /**
     * @param list<array{line_key: string, text: string, x_min: int, x_max: int, y_max: int, y_center: float}> $words
     * @return list<array{text: string, y_center: float}>
     */
    private function groupTsvLines(array $words): array
    {
        $grouped = [];
        foreach ($words as $w) {
            $key = $w['line_key'];
            if (! isset($grouped[$key])) {
                $grouped[$key] = ['parts' => [], 'y_sum' => 0.0, 'count' => 0];
            }
            $grouped[$key]['parts'][] = $w['text'];
            $grouped[$key]['y_sum']  += $w['y_center'];
            $grouped[$key]['count']++;
        }

        $result = [];
        foreach ($grouped as $g) {
            $result[] = [
                'text'     => implode(' ', $g['parts']),
                'y_center' => $g['y_sum'] / max(1, $g['count']),
            ];
        }

        usort($result, static fn (array $a, array $b): int => $a['y_center'] <=> $b['y_center']);

        return $result;
    }

    private function runTesseract(string $pngPath, string $binary, string $language, int $psm, bool $asTsv): string
    {
        try {
            $ocr = (new TesseractOCR($pngPath))
                ->executable($binary)
                ->lang($language)
                ->psm($psm);

            if ($asTsv) {
                $ocr->tsv();
            }

            return (string) $ocr->run();
        } catch (Throwable $e) {
            Log::warning('Tesseract OCR failed on summary image probe', [
                'error' => $e->getMessage(),
            ]);

            return '';
        }
    }
}
