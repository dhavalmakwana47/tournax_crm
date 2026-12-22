<?php

declare(strict_types=1);

use App\Enums\WebhookEventStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('razorpay_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('event_id')->nullable()->unique();
            $table->string('event')->index();
            $table->string('entity_id')->nullable()->index();
            $table->string('razorpay_payment_id')->nullable()->index();
            $table->string('razorpay_subscription_id')->nullable()->index();
            $table->string('signature')->nullable();
            $table->boolean('signature_valid')->default(false);
            $table->string('status')->default(WebhookEventStatus::Received->value)->index();
            $table->json('payload');
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('razorpay_webhook_events');
    }
};

