<?php

declare(strict_types=1);

namespace App\Http\Requests\SubscriptionPlan;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSubscriptionPlanRequest extends FormRequest
{
    use ValidatesPlanPricing;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return array_merge([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:100', 'unique:subscription_plans,slug,' . $this->route('subscription_plan')],
        ], $this->sharedPlanRules());
    }
}
