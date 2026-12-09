<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use App\Enums\SubscriptionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminAssignSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        return $user->can(PermissionEnum::SubscriptionsEdit->value)
            || $user->can(PermissionEnum::SubscriptionsCreate->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id'                  => ['required', 'integer', 'exists:users,id'],
            'mode'                     => ['required', 'string', Rule::in(['existing', 'custom'])],
            'plan_id'                  => ['required_if:mode,existing', 'nullable', 'integer', 'exists:subscription_plans,id'],
            'custom_plan_name'         => ['required_if:mode,custom', 'nullable', 'string', 'max:100'],
            'custom_price'             => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'custom_currency'          => ['nullable', 'string', 'size:3'],
            'custom_max_tournaments'   => ['nullable', 'integer', 'min:1', 'max:10000'],
            'custom_max_teams'         => ['nullable', 'integer', 'min:2', 'max:10000'],
            'custom_description'       => ['nullable', 'string', 'max:500'],
            'features'                 => ['nullable', 'array'],
            'features.*.enabled'       => ['sometimes', 'boolean'],
            'features.*.value'         => ['nullable', 'string', 'max:100'],
            'status'                   => ['required', 'string', Rule::enum(SubscriptionStatus::class)],
            'start_date'               => ['required', 'date'],
            'end_date'                 => ['nullable', 'date', 'after_or_equal:start_date'],
            'cancel_previous_active'   => ['sometimes', 'boolean'],
            'reference_note'           => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.required'             => 'Please select a user or organizer to assign this plan to.',
            'plan_id.required_if'          => 'Please choose an existing subscription plan.',
            'custom_plan_name.required_if' => 'Please enter a name for the custom subscription plan.',
            'end_date.after_or_equal'      => 'End date must be on or after the start date.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'user_id'                => 'user',
            'plan_id'                => 'plan',
            'custom_plan_name'       => 'custom plan name',
            'custom_price'           => 'custom price',
            'custom_currency'        => 'currency',
            'custom_max_tournaments' => 'max active tournaments',
            'custom_max_teams'       => 'max teams per tournament',
            'start_date'             => 'start date',
            'end_date'               => 'end date',
            'reference_note'         => 'reference note',
        ];
    }
}

