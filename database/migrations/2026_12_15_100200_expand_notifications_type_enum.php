<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE notifications MODIFY type ENUM(
            'match_scheduled',
            'room_published',
            'result_uploaded',
            'team_approved',
            'team_rejected',
            'stage_advanced',
            'tournament_update'
        ) NOT NULL");
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE notifications MODIFY type ENUM(
            'match_scheduled',
            'result_uploaded',
            'team_approved',
            'team_rejected',
            'stage_advanced',
            'tournament_update'
        ) NOT NULL");
    }
};
