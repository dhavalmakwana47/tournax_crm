<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournament_participation_requests', function (Blueprint $table): void {
            $table->string('reference_code', 20)->nullable()->unique()->after('tournament_id');
        });

        $rows = DB::table('tournament_participation_requests')
            ->whereNull('reference_code')
            ->get(['id']);

        foreach ($rows as $row) {
            do {
                $code = 'TX-' . strtoupper(Str::random(6));
            } while (DB::table('tournament_participation_requests')->where('reference_code', $code)->exists());

            DB::table('tournament_participation_requests')
                ->where('id', $row->id)
                ->update(['reference_code' => $code]);
        }
    }

    public function down(): void
    {
        Schema::table('tournament_participation_requests', function (Blueprint $table): void {
            $table->dropUnique(['reference_code']);
            $table->dropColumn('reference_code');
        });
    }
};

