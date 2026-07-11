<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            // who actually created the team (user who clicked "create team")
            $table->foreignId('created_by')->nullable()->after('owner_id')->constrained('users')->nullOnDelete();
        });

        Schema::table('players', function (Blueprint $table) {
            // null = guest player (just a name), set = registered user
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();

            // who added this player (organiser or team captain)
            $table->foreignId('added_by')->nullable()->after('user_id')->constrained('users')->nullOnDelete();

            // for guest players to claim their profile later
            $table->string('claim_token', 64)->nullable()->unique()->after('status');
            $table->timestamp('claimed_at')->nullable()->after('claim_token');

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['added_by']);
            $table->dropIndex(['user_id']);
            $table->dropColumn(['user_id', 'added_by', 'claim_token', 'claimed_at']);
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropColumn('created_by');
        });
    }
};
