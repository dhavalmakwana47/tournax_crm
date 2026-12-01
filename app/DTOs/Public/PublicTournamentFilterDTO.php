<?php

declare(strict_types=1);

namespace App\DTOs\Public;

use App\Enums\TournamentStatus;

final readonly class PublicTournamentFilterDTO
{
    public const STATUS_ALL = 'all';

    public function __construct(
        public string $status = TournamentStatus::Published->value,
        public ?string $search = null,
        public ?int $gameId = null,
        public int $perPage = 12,
    ) {}

    public static function fromArray(array $data): self
    {
        $rawStatus = strtolower(trim((string) ($data['status'] ?? '')));
        $allowed = [
            TournamentStatus::Published->value,
            TournamentStatus::Live->value,
            TournamentStatus::Completed->value,
            self::STATUS_ALL,
        ];

        $status = in_array($rawStatus, $allowed, true)
            ? $rawStatus
            : TournamentStatus::Published->value;

        $search = isset($data['search']) ? trim((string) $data['search']) : '';
        $gameId = isset($data['game_id']) && is_numeric($data['game_id']) && (int) $data['game_id'] > 0
            ? (int) $data['game_id']
            : null;

        return new self(
            status:  $status,
            search:  $search !== '' ? $search : null,
            gameId:  $gameId,
            perPage: 12,
        );
    }
}

