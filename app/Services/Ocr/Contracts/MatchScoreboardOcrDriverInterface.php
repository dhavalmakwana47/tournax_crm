<?php

declare(strict_types=1);

namespace App\Services\Ocr\Contracts;

interface MatchScoreboardOcrDriverInterface
{
    /**
     * Extract ordered scoreboard lines from 1..N match screenshot paths.
     *
     * @param list<string> $imagePaths
     * @param array<string, mixed> $context
     * @return list<array{
     *   image_index: int,
     *   lines: list<array{
     *     column: string,
     *     raw_text: string,
     *     ign_guess: string,
     *     finishes: ?int,
     *     detected_rank: ?int
     *   }>
     * }>
     */
    public function extractFromImages(array $imagePaths, array $context = []): array;
}
