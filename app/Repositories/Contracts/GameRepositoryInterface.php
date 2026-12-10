<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\GameDTO;
use App\Models\Game;
use Illuminate\Database\Eloquent\Collection;

interface GameRepositoryInterface
{
    public function all(): Collection;

    public function allActive(): Collection;

    public function findById(string|int $id): Game;

    public function findActiveBySlug(string $slug): Game;

    public function create(GameDTO $dto): Game;

    public function update(Game $game, GameDTO $dto): Game;

    public function delete(Game $game): void;
}
