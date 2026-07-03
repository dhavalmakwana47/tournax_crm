<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('stage_type', ['qualifier', 'league', 'semi_final', 'grand_final', 'knockout', 'swiss']);
            $table->unsignedTinyInteger('order');
            $table->enum('status', ['pending', 'active', 'completed'])->default('pending');
            $table->timestamps();

            $table->index(['tournament_id', 'order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stages');
    }
};
