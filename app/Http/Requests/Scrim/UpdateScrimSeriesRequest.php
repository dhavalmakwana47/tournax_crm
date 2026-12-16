<?php

declare(strict_types=1);

namespace App\Http\Requests\Scrim;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateScrimSeriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $nullable = ['start_date', 'end_date', 'description', 'points_system_id'];
        $merged = [];

        foreach ($nullable as $field) {
            if (! $this->exists($field)) {
                continue;
            }
            $value = $this->input($field);
            $merged[$field] = ($value === '' || $value === null) ? null : $value;
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'game_id' => ['sometimes', 'required', 'integer', 'exists:games,id'],
            'mode' => ['sometimes', 'required', 'string', Rule::in(['solo', 'duo', 'squad'])],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'days_of_week' => ['sometimes', 'required', 'array', 'min:1'],
            'days_of_week.*' => ['string', Rule::in(['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'])],
            'matches_per_session' => ['sometimes', 'integer', 'min:1', 'max:8'],
            'max_teams_per_slot' => ['sometimes', 'integer', 'min:2', 'max:128'],
            'max_players_per_team' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'points_system_id' => ['nullable', 'integer', 'exists:point_systems,id'],
            'auto_confirm_bookings' => ['sometimes', 'boolean'],
            'booking_opens_hours_before' => ['sometimes', 'integer', 'min:0', 'max:168'],
            'booking_closes_minutes_before' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'slots' => ['sometimes', 'array', 'min:1'],
            'slots.*.id' => ['sometimes', 'nullable', 'integer'],
            'slots.*.label' => ['nullable', 'string', 'max:80'],
            'slots.*.start_time' => ['required_with:slots', 'date_format:H:i'],
            'slots.*.end_time' => ['required_with:slots', 'date_format:H:i'],
            'slots.*.capacity' => ['nullable', 'integer', 'min:2', 'max:128'],
            'slots.*.sort_order' => ['sometimes', 'integer', 'min:0'],
            'slots.*.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
