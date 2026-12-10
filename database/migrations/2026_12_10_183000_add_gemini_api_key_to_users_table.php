<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('gemini_api_key')->nullable()->after('remember_token');
        });

        Schema::table('ocr_usage_logs', function (Blueprint $table): void {
            $table->string('key_source', 24)->default('system')->after('model');
        });
    }

    public function down(): void
    {
        Schema::table('ocr_usage_logs', function (Blueprint $table): void {
            $table->dropColumn('key_source');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('gemini_api_key');
        });
    }
};

