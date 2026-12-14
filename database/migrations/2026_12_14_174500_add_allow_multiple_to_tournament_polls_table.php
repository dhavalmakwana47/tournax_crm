<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournament_polls', function (Blueprint $table): void {
            $table->boolean('allow_multiple')->default(false)->after('voter_scope');
            $table->unsignedSmallInteger('max_selections')->nullable()->after('allow_multiple');
        });

        Schema::table('tournament_poll_votes', function (Blueprint $table): void {
            // Keep an index on poll_id before dropping the old composite unique index used by FK
            $table->index('poll_id', 'tournament_poll_votes_poll_id_idx');
            $table->dropUnique(['poll_id', 'voter_key']);
            $table->unique(['poll_id', 'option_id', 'voter_key'], 'tournament_poll_votes_unique_choice');
        });
    }

    public function down(): void
    {
        Schema::table('tournament_poll_votes', function (Blueprint $table): void {
            $table->dropUnique('tournament_poll_votes_unique_choice');
            $table->unique(['poll_id', 'voter_key']);
            $table->dropIndex('tournament_poll_votes_poll_id_idx');
        });

        Schema::table('tournament_polls', function (Blueprint $table): void {
            $table->dropColumn(['allow_multiple', 'max_selections']);
        });
    }
};

