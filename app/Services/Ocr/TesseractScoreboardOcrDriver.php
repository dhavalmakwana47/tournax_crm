<?php

declare(strict_types=1);

namespace App\Services\Ocr;

use App\Services\Ocr\Contracts\MatchScoreboardOcrDriverInterface;
use Illuminate\Support\Facades\Log;
use thiagoalessio\TesseractOCR\TesseractOCR;
use Throwable;

class TesseractScoreboardOcrDriver implements MatchScoreboardOcrDriverInterface
{
    public function __construct(
        private readonly ScoreboardImagePreprocessor $preprocessor,
        private readonly PubgSummaryOcrParser $summaryParser,
    ) {}

    public function extractFromImages(array $imagePaths, array $context = []): array
    {
        $binary   = (string) config('services.ocr.tesseract_binary', 'tesseract');
        $language = (string) config('services.ocr.language', 'eng');
        $results  = [];

        foreach ($imagePaths as $index => $path) {
            $summaryLines = $this->summaryParser->tryParse($path, $binary, $language);
            if ($summaryLines !== null && $summaryLines !== []) {
                $results[] = [
                    'image_index' => $index,
                    'lines'       => $summaryLines,
                ];
                continue;
            }

            $columnFiles = $this->preprocessor->prepareColumnImages($path);
            $lines       = [];

            try {
                foreach ($columnFiles as $column => $tempPng) {
                    $rawOutput = '';
                    try {
                        $rawOutput = (new TesseractOCR($tempPng))
                            ->executable($binary)
                            ->lang($language)
                            ->psm(6)
                            ->run();
                    } catch (Throwable $e) {
                        Log::warning('Tesseract OCR failed on column image', [
                            'image_index' => $index,
                            'column'      => $column,
                            'error'       => $e->getMessage(),
                        ]);
                    }

                    foreach ($this->parseRawColumnText((string) $rawOutput, $column) as $parsedLine) {
                        $lines[] = $parsedLine;
                    }
                }
            } finally {
                foreach ($columnFiles as $tempPng) {
                    @unlink($tempPng);
                }
            }

            $results[] = [
                'image_index' => $index,
                'lines'       => $lines,
            ];
        }

        return $results;
    }

    /**
     * @return list<array{column: string, raw_text: string, ign_guess: string, finishes: ?int, detected_rank: ?int}>
     */
    private function parseRawColumnText(string $rawOutput, string $column): array
    {
        $lines     = preg_split('/\R+/', trim($rawOutput)) ?: [];
        $parsed    = [];
        $pendingRank = null;

        foreach ($lines as $rawLine) {
            $trimmed = trim($rawLine);
            if ($trimmed === '') {
                continue;
            }

            // Standalone rank digit line (e.g. "2", "3", "4")
            if (preg_match('/^#?(\d{1,2})$/', $trimmed, $m)) {
                $candidateRank = (int) $m[1];
                if ($candidateRank >= 1 && $candidateRank <= 100) {
                    $pendingRank = $candidateRank;
                }
                continue;
            }

            $detectedRank = $pendingRank;
            $pendingRank  = null;

            // Inline leading rank (e.g. "3 (Po—HARSHITO | hash" or "2 iQ00ConxKISHAN 0 finishes")
            if (preg_match('/^(\d{1,2})\s+(.+)$/', $trimmed, $rankMatch)) {
                $candidateRank = (int) $rankMatch[1];
                if ($candidateRank >= 1 && $candidateRank <= 100) {
                    $detectedRank ??= $candidateRank;
                    $trimmed        = trim($rankMatch[2]);
                }
            }

            $extracted = $this->splitIgnAndFinishes($trimmed);

            if ($extracted['ign_guess'] === '' && $extracted['finishes'] === null) {
                continue;
            }

            $parsed[] = [
                'column'        => $column,
                'raw_text'      => trim($rawLine),
                'ign_guess'     => $extracted['ign_guess'],
                'finishes'      => $extracted['finishes'],
                'detected_rank' => $detectedRank,
            ];
        }

        return $parsed;
    }

    /**
     * Separate player IGN from trailing "<count> finish/finishes" OCR token.
     *
     * @return array{ign_guess: string, finishes: ?int}
     */
    private function splitIgnAndFinishes(string $line): array
    {
        // Matches e.g. "RaZaOP 4 finishes", "STREET 1 finish", or noisy endings like "4 heushes", "I Finis", "0 hnushes"
        if (preg_match('/^(.*?)\s+([0-9Il|\[\]OoEe]{1,2})\s*[a-zA-Z]{2,10}[\'’]?$/u', $line, $m)) {
            $ign = trim($m[1]);
            $finishes = $this->normalizeKillToken($m[2]);

            return [
                'ign_guess' => $ign,
                'finishes'  => $finishes,
            ];
        }

        // Matches glued number+finish like "RaZaflP 4drushes"
        if (preg_match('/^(.*?)\s+(\d{1,2})[a-zA-Z]{4,}$/u', $line, $m)) {
            return [
                'ign_guess' => trim($m[1]),
                'finishes'  => (int) $m[2],
            ];
        }

        return [
            'ign_guess' => $line,
            'finishes'  => null,
        ];
    }

    private function normalizeKillToken(string $token): ?int
    {
        $clean = strtr(trim($token), [
            'I' => '1',
            'l' => '1',
            '|' => '1',
            '[' => '1',
            'O' => '0',
            'o' => '0',
            'D' => '0',
        ]);

        if (preg_match('/^\d{1,2}$/', $clean)) {
            return (int) $clean;
        }

        return null;
    }
}

