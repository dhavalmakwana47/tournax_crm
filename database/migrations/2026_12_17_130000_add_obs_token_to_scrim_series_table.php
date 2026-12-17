<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scrim_series', function (Blueprint $table): void {
            $table->string('obs_token', 64)->nullable()->unique()->after('slug');
        });

        DB::table('scrim_series')
            ->whereNull('obs_token')
            ->select('id')
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('scrim_series')
                        ->where('id', $row->id)
                        ->update(['obs_token' => Str::random(32)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('scrim_series', function (Blueprint $table): void {
            $table->dropUnique(['obs_token']);
            $table->dropColumn('obs_token');
        });
    }
};

