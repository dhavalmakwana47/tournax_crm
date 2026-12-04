<?php

declare(strict_types=1);

namespace App\Http\Requests\Organizer;

use App\Enums\PaymentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class InitiateSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plan_id'      => ['required', 'integer', 'exists:subscription_plans,id'],
            'payment_type' => ['required', 'string', new Enum(PaymentType::class)],
        ];
    }
}
