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
        Schema::create('group_match', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['match_id', 'group_id']);
            $table->index('group_id');
        });

        // Backfill host lobby for every existing tournament match.
        $now = now();
        DB::table('matches')
            ->whereNotNull('group_id')
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($now): void {
                $payload = [];
                foreach ($rows as $row) {
                    $payload[] = [
                        'match_id' => (int) $row->id,
                        'group_id' => (int) $row->group_id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                if ($payload !== []) {
                    DB::table('group_match')->insertOrIgnore($payload);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_match');
    }
};
