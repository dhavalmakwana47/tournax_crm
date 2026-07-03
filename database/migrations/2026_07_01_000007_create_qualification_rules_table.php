<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qualification_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_stage_id')->constrained('stages')->cascadeOnDelete();
            $table->foreignId('to_stage_id')->constrained('stages')->cascadeOnDelete();
            $table->unsignedSmallInteger('top_n')->nullable();
            $table->unsignedSmallInteger('minimum_points')->nullable();
            $table->unsignedSmallInteger('minimum_rank')->nullable();
            $table->enum('rule_type', ['auto', 'manual'])->default('auto');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qualification_rules');
    }
};
