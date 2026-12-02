<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('player_squad_presets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('game_id')->nullable()->constrained('games')->nullOnDelete();
            $table->string('name', 100);
            $table->string('short_name', 10)->nullable();
            $table->string('country', 3)->nullable();
            $table->string('captain_name', 100)->nullable();
            $table->string('captain_email', 150)->nullable();
            $table->string('captain_phone', 40)->nullable();
            $table->json('players');
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_squad_presets');
    }
};

