<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_statistics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('matches')->default(0);
            $table->unsignedSmallInteger('wins')->default(0);
            $table->unsignedSmallInteger('kills')->default(0);
            $table->unsignedSmallInteger('deaths')->default(0);
            $table->decimal('average_rank', 5, 2)->default(0);
            $table->decimal('average_points', 8, 2)->default(0);
            $table->unsignedTinyInteger('highest_finish')->nullable();

            $table->unique(['team_id', 'tournament_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_statistics');
    }
};
