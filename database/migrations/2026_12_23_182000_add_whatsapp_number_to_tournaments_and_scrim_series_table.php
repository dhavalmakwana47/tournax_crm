<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournaments', function (Blueprint $table): void {
            $table->string('whatsapp_number', 20)->nullable()->after('description');
        });

        Schema::table('scrim_series', function (Blueprint $table): void {
            $table->string('whatsapp_number', 20)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('tournaments', function (Blueprint $table): void {
            $table->dropColumn('whatsapp_number');
        });

        Schema::table('scrim_series', function (Blueprint $table): void {
            $table->dropColumn('whatsapp_number');
        });
    }
};

