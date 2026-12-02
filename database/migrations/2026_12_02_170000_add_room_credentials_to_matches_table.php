<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->string('room_id', 64)->nullable()->after('map');
            $table->string('room_password', 64)->nullable()->after('room_id');
            $table->timestamp('room_published_at')->nullable()->after('room_password');
        });
    }

    public function down(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->dropColumn(['room_id', 'room_password', 'room_published_at']);
        });
    }
};

