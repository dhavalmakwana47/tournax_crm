<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table): void {
            // One-time purchase price (null = not available as one-time)
            $table->decimal('one_time_price', 10, 2)->nullable()->after('price');
        });

        Schema::table('user_subscriptions', function (Blueprint $table): void {
            // 'one_time' or 'subscription' or 'free'
            $table->string('payment_type', 20)->default('free')->after('payment_provider');
            // For one-time payments
            $table->string('razorpay_order_id', 100)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table): void {
            $table->dropColumn('one_time_price');
        });

        Schema::table('user_subscriptions', function (Blueprint $table): void {
            $table->dropColumn('payment_type');
        });
    }
};
