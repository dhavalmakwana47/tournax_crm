<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Drop all foreign keys that reference games.id
        DB::statement('ALTER TABLE maps          DROP FOREIGN KEY maps_game_id_foreign');
        DB::statement('ALTER TABLE players        DROP FOREIGN KEY players_game_id_foreign');
        DB::statement('ALTER TABLE point_systems  DROP FOREIGN KEY point_systems_game_id_foreign');
        DB::statement('ALTER TABLE teams          DROP FOREIGN KEY teams_game_id_foreign');
        DB::statement('ALTER TABLE tournaments    DROP FOREIGN KEY tournaments_game_id_foreign');

        // 2. Also change the referencing columns to BIGINT UNSIGNED
        DB::statement('ALTER TABLE maps          MODIFY game_id BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE players        MODIFY game_id BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE point_systems  MODIFY game_id BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE teams          MODIFY game_id BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE tournaments    MODIFY game_id BIGINT UNSIGNED NOT NULL');

        // 3. Fix games.id to bigint AUTO_INCREMENT
        DB::statement('ALTER TABLE games DROP PRIMARY KEY');
        DB::statement('ALTER TABLE games MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY');

        // 4. Restore all foreign keys
        DB::statement('ALTER TABLE maps         ADD CONSTRAINT maps_game_id_foreign         FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE players       ADD CONSTRAINT players_game_id_foreign       FOREIGN KEY (game_id) REFERENCES games(id)');
        DB::statement('ALTER TABLE point_systems ADD CONSTRAINT point_systems_game_id_foreign FOREIGN KEY (game_id) REFERENCES games(id)');
        DB::statement('ALTER TABLE teams         ADD CONSTRAINT teams_game_id_foreign         FOREIGN KEY (game_id) REFERENCES games(id)');
        DB::statement('ALTER TABLE tournaments   ADD CONSTRAINT tournaments_game_id_foreign   FOREIGN KEY (game_id) REFERENCES games(id)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE maps          DROP FOREIGN KEY maps_game_id_foreign');
        DB::statement('ALTER TABLE players        DROP FOREIGN KEY players_game_id_foreign');
        DB::statement('ALTER TABLE point_systems  DROP FOREIGN KEY point_systems_game_id_foreign');
        DB::statement('ALTER TABLE teams          DROP FOREIGN KEY teams_game_id_foreign');
        DB::statement('ALTER TABLE tournaments    DROP FOREIGN KEY tournaments_game_id_foreign');

        DB::statement('ALTER TABLE maps          MODIFY game_id CHAR(36) NOT NULL');
        DB::statement('ALTER TABLE players        MODIFY game_id CHAR(36) NOT NULL');
        DB::statement('ALTER TABLE point_systems  MODIFY game_id CHAR(36) NULL');
        DB::statement('ALTER TABLE teams          MODIFY game_id CHAR(36) NOT NULL');
        DB::statement('ALTER TABLE tournaments    MODIFY game_id CHAR(36) NOT NULL');

        DB::statement('ALTER TABLE games DROP PRIMARY KEY');
        DB::statement('ALTER TABLE games MODIFY id CHAR(36) NOT NULL');
        DB::statement('ALTER TABLE games ADD PRIMARY KEY (id)');

        DB::statement('ALTER TABLE maps         ADD CONSTRAINT maps_game_id_foreign         FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE players       ADD CONSTRAINT players_game_id_foreign       FOREIGN KEY (game_id) REFERENCES games(id)');
        DB::statement('ALTER TABLE point_systems ADD CONSTRAINT point_systems_game_id_foreign FOREIGN KEY (game_id) REFERENCES games(id)');
        DB::statement('ALTER TABLE teams         ADD CONSTRAINT teams_game_id_foreign         FOREIGN KEY (game_id) REFERENCES games(id)');
        DB::statement('ALTER TABLE tournaments   ADD CONSTRAINT tournaments_game_id_foreign   FOREIGN KEY (game_id) REFERENCES games(id)');
    }
};
