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
        Schema::table('matches', function (Blueprint $table) {
            $table->string('match_type', 32)->default('simple')->after('status');
            $table->index('match_type');
        });

        // Existing multi-group linked matches were created as Round Robin.
        $multiGroupMatchIds = DB::table('group_match')
            ->select('match_id')
            ->groupBy('match_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('match_id');

        if ($multiGroupMatchIds->isNotEmpty()) {
            DB::table('matches')
                ->whereIn('id', $multiGroupMatchIds)
                ->update(['match_type' => 'round_robin']);
        }

        DB::table('matches')
            ->where(function ($query): void {
                $query->where('name', 'like', 'RR:%')
                    ->orWhere('name', '=', 'RR Match');
            })
            ->update(['match_type' => 'round_robin']);
    }

    public function down(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->dropIndex(['match_type']);
            $table->dropColumn('match_type');
        });
    }
};
