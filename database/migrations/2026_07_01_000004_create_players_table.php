<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('game_uid')->nullable();
            $table->enum('role', ['fragger', 'support', 'igl', 'sniper', 'scout'])->nullable();
            $table->string('country', 3)->nullable();
            $table->enum('status', ['active', 'inactive', 'substitute', 'banned'])->default('active');
            $table->timestamps();

            $table->index('team_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('players');
    }
};
