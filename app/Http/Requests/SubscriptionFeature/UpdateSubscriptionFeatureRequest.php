<?php

declare(strict_types=1);

namespace App\Http\Requests\SubscriptionFeature;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSubscriptionFeatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:100', 'unique:subscription_features,name,' . $this->route('subscription_feature')],
            'description' => ['nullable', 'string'],
        ];
    }
}
