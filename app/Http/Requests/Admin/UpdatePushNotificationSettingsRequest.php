<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePushNotificationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'pusher_notifications_enabled' => $this->boolean('pusher_notifications_enabled'),
            'browser_push_alerts_enabled'  => $this->boolean('browser_push_alerts_enabled'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'pusher_notifications_enabled' => ['required', 'boolean'],
            'browser_push_alerts_enabled'  => ['required', 'boolean'],
        ];
    }
}

