<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('point_systems', function (Blueprint $table): void {
            $table->foreignId('scrim_series_id')
                ->nullable()
                ->after('group_id')
                ->constrained('scrim_series')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('point_systems', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('scrim_series_id');
        });
    }
};
