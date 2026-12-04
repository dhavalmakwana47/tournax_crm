<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table): void {
            $table->decimal('actual_price', 10, 2)->nullable()->after('price');
            $table->decimal('one_time_actual_price', 10, 2)->nullable()->after('one_time_price');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table): void {
            $table->dropColumn(['actual_price', 'one_time_actual_price']);
        });
    }
};

