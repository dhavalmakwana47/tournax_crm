<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rank');
            $table->unsignedSmallInteger('placement_points')->default(0);
            $table->unsignedSmallInteger('kill_points')->default(0);
            $table->unsignedSmallInteger('bonus_points')->default(0);
            $table->smallInteger('penalty_points')->default(0);
            $table->unsignedSmallInteger('total_points')->default(0);
            $table->unsignedSmallInteger('kills')->default(0);
            $table->unsignedSmallInteger('finishes')->default(0);
            $table->unsignedInteger('survival_time')->default(0)->comment('seconds');

            $table->unique(['match_id', 'team_id']);
            $table->index(['match_id', 'rank']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_results');
    }
};
