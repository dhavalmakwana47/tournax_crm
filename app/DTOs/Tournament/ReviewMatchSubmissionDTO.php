<?php

declare(strict_types=1);

namespace App\DTOs\Tournament;

use App\Enums\MatchSubmissionStatus;

final readonly class ReviewMatchSubmissionDTO
{
    public function __construct(
        public int $submissionId,
        public int $reviewerId,
        public MatchSubmissionStatus $status,
        public ?string $organizerNote,
    ) {}

    /**
     * @param array<string, mixed> $validated
     */
    public static function fromRequest(array $validated, int $submissionId, int $reviewerId): self
    {
        $note = isset($validated['organizer_note']) && is_string($validated['organizer_note'])
            ? trim($validated['organizer_note'])
            : null;

        return new self(
            submissionId:  $submissionId,
            reviewerId:    $reviewerId,
            status:        MatchSubmissionStatus::from((string) $validated['status']),
            organizerNote: $note === '' ? null : $note,
        );
    }
}

