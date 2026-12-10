<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\GameDTO;
use App\Exceptions\GameException;
use App\Models\Game;
use App\Repositories\Contracts\GameRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class GameRepository implements GameRepositoryInterface
{
    public function all(): Collection
    {
        return Game::withCount(['tournaments'])
            ->orderBy('name')
            ->get();
    }

    public function allActive(): Collection
    {
        return Game::where('is_active', true)->orderBy('name')->get();
    }

    public function findById(string|int $id): Game
    {
        $game = Game::withCount(['tournaments'])->find($id);

        if (! $game) {
            throw GameException::notFound($id);
        }

        return $game;
    }

    public function findActiveBySlug(string $slug): Game
    {
        return Game::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();
    }

    public function create(GameDTO $dto): Game
    {
        return Game::create([
            'name'        => $dto->name,
            'slug'        => $dto->slug ?: Str::slug($dto->name),
            'icon_url'    => $dto->iconUrl,
            'description' => $dto->description,
            'is_active'   => $dto->isActive,
        ]);
    }

    public function update(Game $game, GameDTO $dto): Game
    {
        $game->update([
            'name'        => $dto->name,
            'slug'        => $dto->slug ?: Str::slug($dto->name),
            'icon_url'    => $dto->iconUrl,
            'description' => $dto->description,
            'is_active'   => $dto->isActive,
        ]);

        return $game->fresh();
    }

    public function delete(Game $game): void
    {
        $game->delete();
    }
}
