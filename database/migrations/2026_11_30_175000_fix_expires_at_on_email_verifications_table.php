<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Prevent MariaDB/MySQL from attaching ON UPDATE current_timestamp() to expires_at.
        Schema::table('email_verifications', function (Blueprint $table): void {
            $table->dateTime('expires_at')->change();
        });
    }

    public function down(): void
    {
        Schema::table('email_verifications', function (Blueprint $table): void {
            $table->timestamp('expires_at')->change();
        });
    }
};

