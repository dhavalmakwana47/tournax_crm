<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tournament;

use App\Enums\LeaderboardType;
use App\Enums\PlayerRole;
use App\Enums\RoundStatus;
use App\Enums\StageType;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Enums\TournamentType;
use App\Enums\StageStatus;
use App\Http\Controllers\Controller;
use App\Models\Game;
use Illuminate\Http\JsonResponse;

class TournamentMetaController extends Controller
{
    /**
     * @group Tournaments
     * @authenticated
     *
     * Tournament meta
     *
     * Returns all enum options needed to build the create-tournament and create-stage forms (modes, types, leaderboard types, player roles, stage types).
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "data": {
     *     "modes": [{"value": "solo", "label": "Solo"}, {"value": "squad", "label": "Squad"}],
     *     "tournament_types": [{"value": "battle_royale", "label": "Battle Royale"}],
     *     "leaderboard_types": [{"value": "points", "label": "Points"}],
     *     "player_roles": [{"value": "captain", "label": "Captain"}],
     *     "stage_types": [{"value": "league", "label": "League"}, {"value": "knockout", "label": "Knockout"}]
     *   }
     * }
     */
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'modes'             => array_map(fn(TournamentMode $e) => ['value' => $e->value, 'label' => ucfirst($e->value)], TournamentMode::cases()),
                'tournament_types'  => array_map(fn(TournamentType $e) => ['value' => $e->value, 'label' => str_replace('_', ' ', ucwords($e->value, '_'))], TournamentType::cases()),
                'leaderboard_types' => array_map(fn(LeaderboardType $e) => ['value' => $e->value, 'label' => ucfirst($e->value)], LeaderboardType::cases()),
                'player_roles'      => array_map(fn(PlayerRole $e) => ['value' => $e->value, 'label' => ucfirst($e->value)], PlayerRole::cases()),
                'stage_types'       => array_map(fn(StageType $e) => ['value' => $e->value, 'label' => str_replace('_', ' ', ucwords($e->value, '_'))], StageType::cases()),
                'status'            => array_map(fn(TournamentStatus $e) => ['value' => $e->value, 'label' => ucfirst($e->value)], TournamentStatus::cases()),
                'stage_status'      => array_map(fn(StageStatus $e) => ['value' => $e->value, 'label' => ucfirst($e->value)], StageStatus::cases()),
                'round_status'      => array_map(fn(RoundStatus $e) => ['value' => $e->value, 'label' => ucfirst($e->value)], RoundStatus::cases()),
                'games'             => Game::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug']),
            ],
        ]);
    }
}
