<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('live_match_scores', function (Blueprint $table): void {
            $table->unsignedTinyInteger('knocked_players')->default(0)->after('alive_players');
        });
    }

    public function down(): void
    {
        Schema::table('live_match_scores', function (Blueprint $table): void {
            $table->dropColumn('knocked_players');
        });
    }
};

