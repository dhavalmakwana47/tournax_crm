<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scrim_sessions', function (Blueprint $table): void {
            $table->foreignId('points_system_id')
                ->nullable()
                ->after('status')
                ->constrained('point_systems')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('scrim_sessions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('points_system_id');
        });
    }
};
