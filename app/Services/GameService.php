<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\GameDTO;
use App\Exceptions\GameException;
use App\Models\Game;
use App\Repositories\Contracts\GameRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GameService
{
    public function __construct(
        private readonly GameRepositoryInterface $gameRepository,
    ) {}

    public function list(): Collection
    {
        return $this->gameRepository->all();
    }

    public function listActive(): Collection
    {
        return $this->gameRepository->allActive();
    }

    public function find(string|int $id): Game
    {
        return $this->gameRepository->findById($id);
    }

    public function create(GameDTO $dto): Game
    {
        return DB::transaction(function () use ($dto): Game {
            $game = $this->gameRepository->create($dto);
            Log::info('Game created', ['game' => $game->name]);
            return $game;
        });
    }

    public function update(string|int $id, GameDTO $dto): Game
    {
        return DB::transaction(function () use ($id, $dto): Game {
            $game = $this->gameRepository->findById($id);
            $game = $this->gameRepository->update($game, $dto);
            Log::info('Game updated', ['game' => $game->name]);
            return $game;
        });
    }

    public function delete(string|int $id): void
    {
        DB::transaction(function () use ($id): void {
            $game = $this->gameRepository->findById($id);

            if ($game->tournaments()->exists() || $game->teams()->exists() || $game->players()->exists()) {
                throw GameException::hasActiveData($game->name);
            }

            $this->gameRepository->delete($game);
            Log::info('Game deleted', ['game' => $game->name]);
        });
    }
}
