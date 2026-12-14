<?php

declare(strict_types=1);

namespace App\DTOs\Player;

use App\Enums\MatchSubmissionType;
use Illuminate\Http\UploadedFile;

final readonly class SubmitMatchProofDTO
{
    /**
     * @param list<UploadedFile> $images
     */
    public function __construct(
        public int $matchId,
        public int $teamId,
        public MatchSubmissionType $type,
        public ?int $claimedRank,
        public ?int $claimedKills,
        public ?string $reason,
        public array $images,
    ) {}

    /**
     * @param array<string, mixed> $validated
     * @param list<UploadedFile> $images
     */
    public static function fromRequest(array $validated, array $images): self
    {
        $type = MatchSubmissionType::tryFrom((string) ($validated['type'] ?? 'proof'))
            ?? MatchSubmissionType::Proof;

        $reason = isset($validated['reason']) && is_string($validated['reason'])
            ? trim($validated['reason'])
            : null;

        return new self(
            matchId:      (int) $validated['match_id'],
            teamId:       (int) $validated['team_id'],
            type:         $type,
            claimedRank:  isset($validated['claimed_rank']) && $validated['claimed_rank'] !== '' ? (int) $validated['claimed_rank'] : null,
            claimedKills: isset($validated['claimed_kills']) && $validated['claimed_kills'] !== '' ? (int) $validated['claimed_kills'] : null,
            reason:       $reason === '' ? null : $reason,
            images:       $images,
        );
    }
}

