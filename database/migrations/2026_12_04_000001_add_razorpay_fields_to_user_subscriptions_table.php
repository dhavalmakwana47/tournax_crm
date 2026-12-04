<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_subscriptions', function (Blueprint $table): void {
            $table->string('razorpay_order_id', 100)->nullable()->after('provider_subscription_id');
            $table->string('razorpay_payment_id', 100)->nullable()->after('razorpay_order_id');
        });
    }

    public function down(): void
    {
        Schema::table('user_subscriptions', function (Blueprint $table): void {
            $table->dropColumn(['razorpay_order_id', 'razorpay_payment_id']);
        });
    }
};
