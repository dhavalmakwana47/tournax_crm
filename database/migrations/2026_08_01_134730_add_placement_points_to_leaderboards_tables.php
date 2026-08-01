<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'group_leaderboards',
            'round_leaderboards',
            'stage_leaderboards',
            'tournament_leaderboards',
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->unsignedSmallInteger('placement_points')->default(0)->after('kills');
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'group_leaderboards',
            'round_leaderboards',
            'stage_leaderboards',
            'tournament_leaderboards',
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('placement_points');
            });
        }
    }
};
