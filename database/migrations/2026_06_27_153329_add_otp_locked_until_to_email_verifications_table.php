<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_verifications', function (Blueprint $table): void {
            $table->timestamp('otp_locked_until')->nullable()->after('resend_window_start');
            $table->timestamp('last_sent_at')->nullable()->after('otp_locked_until');
        });
    }

    public function down(): void
    {
        Schema::table('email_verifications', function (Blueprint $table): void {
            $table->dropColumn(['otp_locked_until', 'last_sent_at']);
        });
    }
};
