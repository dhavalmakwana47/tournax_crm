<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('matches', 'scrim_session_id')) {
            Schema::table('matches', function (Blueprint $table): void {
                $table->foreignId('scrim_session_id')
                    ->nullable()
                    ->after('group_id')
                    ->constrained('scrim_sessions')
                    ->cascadeOnDelete();
                $table->index(['scrim_session_id', 'status']);
            });
        }

        $driver = Schema::getConnection()->getDriverName();

        try {
            Schema::table('matches', function (Blueprint $table): void {
                $table->dropForeign(['group_id']);
            });
        } catch (\Throwable) {
            // Foreign key name may differ across environments.
        }

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE matches MODIFY group_id BIGINT UNSIGNED NULL');
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE matches ALTER COLUMN group_id DROP NOT NULL');
        }

        try {
            Schema::table('matches', function (Blueprint $table): void {
                $table->foreign('group_id')->references('id')->on('groups')->nullOnDelete();
            });
        } catch (\Throwable) {
            // Already nullable / FK already present.
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('matches', 'scrim_session_id')) {
            Schema::table('matches', function (Blueprint $table): void {
                $table->dropForeign(['scrim_session_id']);
                $table->dropIndex(['scrim_session_id', 'status']);
                $table->dropColumn('scrim_session_id');
            });
        }
    }
};
