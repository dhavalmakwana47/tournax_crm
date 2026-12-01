<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\TournamentStatus;

final readonly class OrganizerTournamentFilterDTO
{
    public const ALLOWED_SORTS = ['latest', 'start_date', 'capacity', 'name'];

    public function __construct(
        public ?string $status,
        public ?string $search,
        public ?int $gameId,
        public string $sort,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $rawStatus = isset($data['status']) ? trim((string) $data['status']) : '';
        $validStatuses = array_map(static fn (TournamentStatus $s): string => $s->value, TournamentStatus::cases());
        $status = in_array($rawStatus, $validStatuses, true) ? $rawStatus : null;

        $rawSearch = isset($data['search']) ? trim((string) $data['search']) : '';
        $search = $rawSearch !== '' ? $rawSearch : null;

        $rawGameId = isset($data['game_id']) && $data['game_id'] !== '' ? (int) $data['game_id'] : null;
        $gameId = ($rawGameId !== null && $rawGameId > 0) ? $rawGameId : null;

        $rawSort = isset($data['sort']) ? trim((string) $data['sort']) : 'latest';
        $sort = in_array($rawSort, self::ALLOWED_SORTS, true) ? $rawSort : 'latest';

        return new self(
            status: $status,
            search: $search,
            gameId: $gameId,
            sort:   $sort,
        );
    }
}

