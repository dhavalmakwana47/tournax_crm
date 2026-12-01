<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournament_settings', function (Blueprint $table): void {
            $table->boolean('registration_form_enabled')
                ->default(false)
                ->after('registration_end');
        });
    }

    public function down(): void
    {
        Schema::table('tournament_settings', function (Blueprint $table): void {
            $table->dropColumn('registration_form_enabled');
        });
    }
};

