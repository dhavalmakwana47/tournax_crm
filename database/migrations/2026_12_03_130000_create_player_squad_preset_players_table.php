<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('player_squad_preset_players', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('preset_id')->constrained('player_squad_presets')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 20);
            $table->string('game_uid', 18);
            $table->string('role', 30);
            $table->string('country', 3)->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['preset_id', 'sort_order']);
            $table->index('user_id');
        });

        $now = now();
        $validUserIds = DB::table('users')->pluck('id')->flip()->all();

        DB::table('player_squad_presets')
            ->orderBy('id')
            ->chunkById(100, function ($presets) use ($now, $validUserIds): void {
                $rows = [];

                foreach ($presets as $preset) {
                    $decoded = is_string($preset->players)
                        ? json_decode($preset->players, true)
                        : (array) $preset->players;

                    if (! is_array($decoded)) {
                        continue;
                    }

                    foreach (array_values($decoded) as $index => $player) {
                        if (! is_array($player)) {
                            continue;
                        }

                        $name = substr(trim((string) ($player['name'] ?? '')), 0, 20);
                        $gameUid = substr(trim((string) ($player['game_uid'] ?? '')), 0, 18);

                        if ($name === '' || $gameUid === '') {
                            continue;
                        }

                        $candidateUserId = isset($player['user_id']) && $player['user_id'] !== ''
                            ? (int) $player['user_id']
                            : null;
                        $country = substr(strtoupper(trim((string) ($player['country'] ?? ''))), 0, 3);

                        $rows[] = [
                            'preset_id'  => $preset->id,
                            'user_id'    => ($candidateUserId !== null && isset($validUserIds[$candidateUserId])) ? $candidateUserId : null,
                            'name'       => $name,
                            'game_uid'   => $gameUid,
                            'role'       => substr(trim((string) ($player['role'] ?? 'fragger')), 0, 30),
                            'country'    => $country !== '' ? $country : null,
                            'sort_order' => $index,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                if ($rows !== []) {
                    DB::table('player_squad_preset_players')->insert($rows);
                }
            });

        Schema::table('player_squad_presets', function (Blueprint $table): void {
            $table->dropColumn('players');
        });
    }

    public function down(): void
    {
        Schema::table('player_squad_presets', function (Blueprint $table): void {
            $table->json('players')->nullable()->after('captain_phone');
        });

        DB::table('player_squad_presets')
            ->orderBy('id')
            ->chunkById(100, function ($presets): void {
                $presetIds = $presets->pluck('id')->all();
                $grouped = DB::table('player_squad_preset_players')
                    ->whereIn('preset_id', $presetIds)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get()
                    ->groupBy('preset_id');

                foreach ($presets as $preset) {
                    $players = ($grouped->get($preset->id) ?? collect())->map(fn ($row): array => [
                        'user_id'  => $row->user_id,
                        'name'     => $row->name,
                        'game_uid' => $row->game_uid,
                        'role'     => $row->role,
                        'country'  => $row->country,
                    ])->values()->all();

                    DB::table('player_squad_presets')
                        ->where('id', $preset->id)
                        ->update(['players' => json_encode($players)]);
                }
            });

        Schema::dropIfExists('player_squad_preset_players');
    }
};

