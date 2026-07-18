<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('point_system_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('point_system_id')->constrained('point_systems')->cascadeOnDelete();
            $table->unsignedTinyInteger('placement');
            $table->decimal('placement_points', 5, 2);
            $table->timestamps();

            $table->unique(['point_system_id', 'placement']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('point_system_rules');
    }
};
