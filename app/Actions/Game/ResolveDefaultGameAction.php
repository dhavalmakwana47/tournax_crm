<?php

declare(strict_types=1);

namespace App\Actions\Game;

use App\Models\Game;
use Illuminate\Support\Str;

class ResolveDefaultGameAction
{
    private const NAME = 'BGMI';

    public function handle(): Game
    {
        return Game::firstOrCreate(
            ['slug' => Str::slug(self::NAME)],
            [
                'name'        => self::NAME,
                'description' => 'Battlegrounds Mobile India',
                'is_active'   => true,
            ]
        );
    }
}
