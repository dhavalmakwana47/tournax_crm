<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use App\Models\Tournament;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Support\Collection;

final class TournamentCopilotSourceResolver
{
    public function __construct(
        private readonly TournamentRepositoryInterface $tournamentRepository,
    ) {}

    public function resolve(string $prompt, int $organizerId): ?Tournament
    {
        $owned = $this->tournamentRepository->listOwnedNameIndex($organizerId);
        if ($owned->isEmpty()) {
            return null;
        }

        $haystack = mb_strtolower(trim($prompt));
        $matched = $this->matchByOwnedName($owned, $haystack);
        if ($matched === null) {
            return null;
        }

        if (! $this->looksLikeCopyIntent($prompt) && ! $this->nameIsDominant($haystack, (string) $matched->name)) {
            return null;
        }

        return $this->tournamentRepository->findOwnedById($organizerId, (int) $matched->id);
    }

    /**
     * @param  Collection<int, Tournament>|\Illuminate\Database\Eloquent\Collection<int, Tournament>  $owned
     */
    private function matchByOwnedName($owned, string $haystack): ?Tournament
    {
        $sorted = $owned->sortByDesc(static fn (Tournament $tournament): int => mb_strlen((string) $tournament->name))->values();

        foreach ($sorted as $tournament) {
            $name = mb_strtolower(trim((string) $tournament->name));
            if ($name !== '' && mb_strlen($name) >= 6 && str_contains($haystack, $name)) {
                return $tournament;
            }
        }

        return null;
    }

    public function looksLikeCopyIntent(string $prompt): bool
    {
        return (bool) preg_match(
            '/\b(copy|clone|duplicate|reuse|same as|from|based on|mirror|import from)\b/u',
            mb_strtolower(trim($prompt)),
        );
    }

    private function nameIsDominant(string $haystack, string $name): bool
    {
        $clean = trim(preg_replace('/\s+/u', ' ', $haystack) ?? $haystack);
        $target = mb_strtolower(trim($name));

        return $clean === $target || str_starts_with($clean, $target);
    }
}
