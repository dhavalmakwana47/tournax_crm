<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('player_statistics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('kills')->default(0);
            $table->unsignedInteger('damage')->default(0);
            $table->unsignedSmallInteger('headshots')->default(0);
            $table->unsignedSmallInteger('assists')->default(0);
            $table->unsignedSmallInteger('revives')->default(0);
            $table->decimal('average_finish', 5, 2)->default(0);
            $table->unsignedSmallInteger('mvp_count')->default(0);

            $table->unique(['player_id', 'tournament_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_statistics');
    }
};
