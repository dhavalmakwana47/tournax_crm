<?php

declare(strict_types=1);

namespace App\Http\Requests\Organizer;

use App\Enums\PaymentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class VerifyPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isOneTime = $this->input('payment_type') === PaymentType::OneTime->value;

        return [
            'plan_id'                  => ['required', 'integer', 'exists:subscription_plans,id'],
            'payment_type'             => ['required', 'string', new Enum(PaymentType::class)],
            'razorpay_payment_id'      => ['required', 'string'],
            'razorpay_signature'       => ['required', 'string'],
            'razorpay_order_id'        => [$isOneTime ? 'required' : 'nullable', 'string'],
            'razorpay_subscription_id' => [! $isOneTime ? 'required' : 'nullable', 'string'],
        ];
    }
}
