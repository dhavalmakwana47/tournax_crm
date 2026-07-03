<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('awards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('player_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('award_type', ['champion', 'runner_up', 'mvp', 'kill_leader', 'best_igl']);
            $table->string('value')->nullable();

            $table->index(['tournament_id', 'award_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('awards');
    }
};
