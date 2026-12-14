<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('donor_name', 120);
            $table->string('donor_email', 160);
            $table->string('donor_phone', 25)->nullable();
            $table->unsignedInteger('amount');
            $table->string('currency', 10)->default('INR');
            $table->string('message', 500)->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->boolean('accepted_terms')->default(true);
            $table->string('status', 20)->default('pending')->index();
            $table->string('receipt_number', 64)->nullable()->unique();
            $table->string('razorpay_order_id', 100)->unique();
            $table->string('razorpay_payment_id', 100)->nullable()->index();
            $table->string('razorpay_signature', 255)->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};

