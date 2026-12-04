<?php

declare(strict_types=1);

namespace App\Http\Requests\SubscriptionPlan;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSubscriptionPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'            => ['required', 'string', 'max:100'],
            'slug'            => ['required', 'string', 'max:100', 'unique:subscription_plans,slug,' . $this->route('subscription_plan')],
            'price'           => ['required', 'numeric', 'min:0'],
            'currency'        => ['sometimes', 'string', 'size:3'],
            'billing_cycle'   => ['required', 'string', 'in:forever,monthly,yearly,lifetime,weekly'],
            'is_active'       => ['sometimes', 'boolean'],
            'max_teams'       => ['nullable', 'integer', 'min:2', 'max:10000'],
            'max_tournaments' => ['nullable', 'integer', 'min:1'],
            'description'     => ['nullable', 'string'],
            'feature_pivot'   => ['sometimes', 'array'],
            'feature_pivot.*' => ['array'],
            'feature_pivot.*.value' => ['nullable', 'string'],
        ];
    }
}
