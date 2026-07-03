<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tournaments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->enum('mode', ['solo', 'duo', 'squad']);
            $table->enum('tournament_type', ['league', 'knockout', 'swiss', 'battle_royale']);
            $table->enum('status', ['draft', 'published', 'live', 'completed'])->default('draft');
            $table->unsignedSmallInteger('max_teams');
            $table->unsignedTinyInteger('max_players_per_team');
            $table->dateTime('start_date');
            $table->dateTime('end_date');
            $table->foreignId('points_system_id')->nullable()->constrained('points_systems')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tournaments');
    }
};
