<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('player_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('kills')->default(0);
            $table->unsignedSmallInteger('assists')->default(0);
            $table->unsignedInteger('damage')->default(0);
            $table->unsignedSmallInteger('headshots')->default(0);
            $table->unsignedSmallInteger('revives')->default(0);
            $table->unsignedInteger('healing')->default(0);
            $table->unsignedInteger('survival_time')->default(0)->comment('seconds');
            $table->unsignedSmallInteger('finishes')->default(0);

            $table->unique(['match_id', 'player_id']);
            $table->index(['match_id', 'team_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_results');
    }
};
