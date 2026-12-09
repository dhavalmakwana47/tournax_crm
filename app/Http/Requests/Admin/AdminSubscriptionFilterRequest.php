<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\PaymentProvider;
use App\Enums\PaymentType;
use App\Enums\PermissionEnum;
use App\Enums\SubscriptionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminSubscriptionFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(PermissionEnum::SubscriptionsView->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status'           => ['nullable', 'string', Rule::enum(SubscriptionStatus::class)],
            'plan_id'          => ['nullable', 'integer', 'min:1'],
            'payment_provider' => ['nullable', 'string', Rule::enum(PaymentProvider::class)],
            'payment_type'     => ['nullable', 'string', Rule::enum(PaymentType::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.Illuminate\Validation\Rules\Enum'           => 'The selected subscription status is invalid.',
            'payment_provider.Illuminate\Validation\Rules\Enum' => 'The selected payment provider is invalid.',
            'payment_type.Illuminate\Validation\Rules\Enum'     => 'The selected payment type is invalid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status'           => 'subscription status',
            'plan_id'          => 'subscription plan',
            'payment_provider' => 'payment provider',
            'payment_type'     => 'payment type',
        ];
    }
}

