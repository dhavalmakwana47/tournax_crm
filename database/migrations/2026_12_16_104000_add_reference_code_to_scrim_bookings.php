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
        Schema::table('scrim_bookings', function (Blueprint $table): void {
            $table->string('reference_code', 16)->nullable()->after('id');
        });

        Schema::table('scrim_bookings', function (Blueprint $table): void {
            $table->unique('reference_code');
        });

        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;
        $used = [];

        $ids = DB::table('scrim_bookings')->whereNull('reference_code')->orderBy('id')->pluck('id');
        foreach ($ids as $id) {
            do {
                $suffix = '';
                for ($i = 0; $i < 6; $i++) {
                    $suffix .= $alphabet[random_int(0, $maxIndex)];
                }
                $code = 'SX-'.$suffix;
            } while (isset($used[$code]) || DB::table('scrim_bookings')->where('reference_code', $code)->exists());

            $used[$code] = true;
            DB::table('scrim_bookings')->where('id', $id)->update(['reference_code' => $code]);
        }
    }

    public function down(): void
    {
        Schema::table('scrim_bookings', function (Blueprint $table): void {
            $table->dropUnique(['reference_code']);
            $table->dropColumn('reference_code');
        });
    }
};
