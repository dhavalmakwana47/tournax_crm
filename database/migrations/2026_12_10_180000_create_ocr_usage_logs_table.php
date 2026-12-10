<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ocr_usage_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('match_id')->nullable()->constrained('matches')->nullOnDelete();
            $table->string('driver', 32);
            $table->string('model', 64)->nullable();
            $table->unsignedSmallInteger('images_count')->default(1);
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('candidates_tokens')->default(0);
            $table->unsignedInteger('total_tokens')->default(0);
            $table->string('status', 32);
            $table->string('error_message', 500)->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamps();

            $table->index(['driver', 'status', 'created_at'], 'ocr_usage_driver_status_created_idx');
            $table->index(['user_id', 'driver', 'created_at'], 'ocr_usage_user_driver_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ocr_usage_logs');
    }
};

