<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\MatchStatus;
use App\Enums\MatchType;
use DateTimeInterface;

final readonly class CreateMatchDTO
{
    public function __construct(
        public int                $groupId,
        public int                $matchNumber,
        public ?string            $name,
        public ?string            $map,
        public ?DateTimeInterface $scheduledAt,
        public MatchStatus        $status,
        public ?string            $roomId = null,
        public ?string            $roomPassword = null,
        public ?DateTimeInterface $roomPublishedAt = null,
        public MatchType          $matchType = MatchType::Simple,
    ) {}

    public static function fromArray(array $data, int $groupId): self
    {
        $roomId = isset($data['room_id']) ? trim((string) $data['room_id']) : '';
        $roomPassword = isset($data['room_password']) ? trim((string) $data['room_password']) : '';
        $publishRoom = (bool) ($data['publish_room'] ?? false);

        return new self(
            groupId:         $groupId,
            matchNumber:     (int) $data['match_number'],
            name:            $data['name'] ?? null,
            map:             $data['map'] ?? null,
            scheduledAt:     ! empty($data['scheduled_at']) ? new \DateTime((string) $data['scheduled_at']) : null,
            status:          isset($data['status']) ? MatchStatus::tryFrom($data['status']) ?? MatchStatus::Scheduled : MatchStatus::Scheduled,
            roomId:          $roomId !== '' ? $roomId : null,
            roomPassword:    $roomPassword !== '' ? $roomPassword : null,
            roomPublishedAt: ($publishRoom && $roomId !== '') ? now() : null,
            matchType:       MatchType::tryFrom((string) ($data['match_type'] ?? '')) ?? MatchType::Simple,
        );
    }
}
