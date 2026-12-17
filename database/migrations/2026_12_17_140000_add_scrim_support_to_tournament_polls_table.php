<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournament_polls', function (Blueprint $table): void {
            $table->dropForeign(['tournament_id']);
        });

        Schema::table('tournament_polls', function (Blueprint $table): void {
            $table->unsignedBigInteger('tournament_id')->nullable()->change();
            $table->foreign('tournament_id')->references('id')->on('tournaments')->cascadeOnDelete();
            $table->foreignId('scrim_series_id')->nullable()->after('tournament_id')->constrained('scrim_series')->cascadeOnDelete();
            $table->foreignId('scrim_session_id')->nullable()->after('scrim_series_id')->constrained('scrim_sessions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tournament_polls', function (Blueprint $table): void {
            $table->dropForeign(['scrim_session_id']);
            $table->dropForeign(['scrim_series_id']);
            $table->dropColumn(['scrim_series_id', 'scrim_session_id']);
            $table->dropForeign(['tournament_id']);
            $table->unsignedBigInteger('tournament_id')->nullable(false)->change();
            $table->foreign('tournament_id')->references('id')->on('tournaments')->cascadeOnDelete();
        });
    }
};

