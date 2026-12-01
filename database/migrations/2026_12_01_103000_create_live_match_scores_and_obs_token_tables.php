<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournaments', function (Blueprint $table): void {
            $table->string('obs_token', 64)->nullable()->unique()->after('slug');
        });

        Schema::create('live_match_scores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->unsignedTinyInteger('alive_players')->default(4);
            $table->boolean('is_eliminated')->default(false);
            $table->unsignedSmallInteger('eliminated_rank')->nullable();
            $table->unsignedSmallInteger('kills')->default(0);
            $table->integer('bonus_points')->default(0);
            $table->integer('penalty_points')->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['match_id', 'team_id']);
            $table->index(['match_id', 'is_eliminated', 'eliminated_rank'], 'live_scores_match_elim_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_match_scores');

        Schema::table('tournaments', function (Blueprint $table): void {
            $table->dropUnique(['obs_token']);
            $table->dropColumn('obs_token');
        });
    }
};

