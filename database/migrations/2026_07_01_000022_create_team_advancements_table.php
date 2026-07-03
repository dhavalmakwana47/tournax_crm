<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_advancements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_stage_id')->nullable()->constrained('stages')->nullOnDelete();
            $table->foreignId('from_round_id')->nullable()->constrained('rounds')->nullOnDelete();
            $table->foreignId('from_group_id')->nullable()->constrained('groups')->nullOnDelete();
            $table->foreignId('to_stage_id')->nullable()->constrained('stages')->nullOnDelete();
            $table->foreignId('to_round_id')->nullable()->constrained('rounds')->nullOnDelete();
            $table->foreignId('to_group_id')->nullable()->constrained('groups')->nullOnDelete();
            $table->string('qualified_by')->nullable();
            $table->string('qualified_value')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['team_id', 'to_stage_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_advancements');
    }
};
