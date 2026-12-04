<?php

declare(strict_types=1);

namespace App\Http\Requests\SubscriptionPlan;

use Illuminate\Validation\Validator;

trait ValidatesPlanPricing
{
    /**
     * @return array<string, mixed>
     */
    protected function sharedPlanRules(): array
    {
        return [
            'price'                 => ['required', 'numeric', 'min:0'],
            'actual_price'          => ['nullable', 'numeric', 'min:0'],
            'one_time_price'        => ['nullable', 'numeric', 'min:0'],
            'one_time_actual_price' => ['nullable', 'numeric', 'min:0'],
            'currency'              => ['sometimes', 'string', 'size:3'],
            'billing_cycle'         => ['required', 'string', 'in:forever,monthly,yearly,lifetime,weekly'],
            'is_active'             => ['sometimes', 'boolean'],
            'max_teams'             => ['nullable', 'integer', 'min:2', 'max:10000'],
            'max_tournaments'       => ['nullable', 'integer', 'min:1'],
            'description'           => ['nullable', 'string'],
            'feature_pivot'         => ['sometimes', 'array'],
            'feature_pivot.*'       => ['array'],
            'feature_pivot.*.value' => ['nullable', 'string'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $price = $this->input('price');
                $actualPrice = $this->input('actual_price');
                $oneTimePrice = $this->input('one_time_price');
                $oneTimeActualPrice = $this->input('one_time_actual_price');

                if ($actualPrice !== null && $actualPrice !== '' && $price !== null && $price !== '') {
                    if ((float) $actualPrice <= (float) $price) {
                        $validator->errors()->add('actual_price', 'Actual price must be greater than the selling price.');
                    }
                }

                if ($oneTimeActualPrice !== null && $oneTimeActualPrice !== '') {
                    if ($oneTimePrice === null || $oneTimePrice === '') {
                        $validator->errors()->add('one_time_actual_price', 'Set a One-Time Price before setting a One-Time Actual Price.');
                    } elseif ((float) $oneTimeActualPrice <= (float) $oneTimePrice) {
                        $validator->errors()->add('one_time_actual_price', 'One-time actual price must be greater than the one-time price.');
                    }
                }
            },
        ];
    }
}

