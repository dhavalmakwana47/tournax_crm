<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tournament;

use App\Enums\LeaderboardType;
use App\Enums\PlayerRole;
use App\Enums\TournamentMode;
use App\Enums\TournamentType;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class TournamentMetaController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'modes'             => array_map(fn(TournamentMode $e) => ['value' => $e->value, 'label' => ucfirst($e->value)], TournamentMode::cases()),
                'tournament_types'  => array_map(fn(TournamentType $e) => ['value' => $e->value, 'label' => str_replace('_', ' ', ucwords($e->value, '_'))], TournamentType::cases()),
                'leaderboard_types' => array_map(fn(LeaderboardType $e) => ['value' => $e->value, 'label' => ucfirst($e->value)], LeaderboardType::cases()),
                'player_roles'      => array_map(fn(PlayerRole $e) => ['value' => $e->value, 'label' => ucfirst($e->value)], PlayerRole::cases()),
            ],
        ]);
    }
}
