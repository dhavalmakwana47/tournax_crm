<?php

declare(strict_types=1);

namespace App\Http\Requests\SubscriptionFeature;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubscriptionFeatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:100', 'unique:subscription_features,name'],
            'description' => ['nullable', 'string'],
        ];
    }
}
