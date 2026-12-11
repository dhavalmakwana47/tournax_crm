<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ocr_usage_logs', function (Blueprint $table): void {
            $table->string('feature', 40)->default('ocr')->after('driver');
            $table->index(['feature', 'driver', 'created_at'], 'ocr_usage_feature_driver_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('ocr_usage_logs', function (Blueprint $table): void {
            $table->dropIndex('ocr_usage_feature_driver_created_idx');
            $table->dropColumn('feature');
        });
    }
};
