<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stages', function (Blueprint $table): void {
            $table->text('description')->nullable()->after('name');
            $table->dateTime('start_at')->nullable()->after('status');
            $table->dateTime('end_at')->nullable()->after('start_at');
        });

        Schema::table('rounds', function (Blueprint $table): void {
            $table->text('description')->nullable()->after('name');
            $table->dateTime('start_at')->nullable()->after('status');
            $table->dateTime('end_at')->nullable()->after('start_at');
        });

        Schema::table('groups', function (Blueprint $table): void {
            $table->text('description')->nullable()->after('name');
            $table->dateTime('start_at')->nullable()->after('status');
            $table->dateTime('end_at')->nullable()->after('start_at');
        });
    }

    public function down(): void
    {
        Schema::table('groups', function (Blueprint $table): void {
            $table->dropColumn(['description', 'start_at', 'end_at']);
        });

        Schema::table('rounds', function (Blueprint $table): void {
            $table->dropColumn(['description', 'start_at', 'end_at']);
        });

        Schema::table('stages', function (Blueprint $table): void {
            $table->dropColumn(['description', 'start_at', 'end_at']);
        });
    }
};

