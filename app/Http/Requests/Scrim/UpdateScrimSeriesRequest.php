<?php

declare(strict_types=1);

namespace App\Http\Requests\Scrim;

use App\Enums\RoleEnum;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateScrimSeriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole(RoleEnum::Organizer->value);
    }

    protected function prepareForValidation(): void
    {
        $nullable = ['start_date', 'end_date', 'description', 'whatsapp_number', 'points_system_id'];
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
        $scrimId = $this->route('scrim');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'whatsapp_number' => ['nullable', 'string', 'max:20', 'regex:/^\+?[\d\s\-]{7,20}$/'],
            'game_id' => ['sometimes', 'required', 'integer', Rule::exists('games', 'id')->where('is_active', true)],
            'mode' => ['sometimes', 'required', 'string', Rule::in(['solo', 'duo', 'squad'])],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'days_of_week' => ['sometimes', 'required', 'array', 'min:1'],
            'days_of_week.*' => ['string', 'distinct', Rule::in(['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'])],
            'matches_per_session' => ['sometimes', 'integer', 'min:1', 'max:8'],
            'max_teams_per_slot' => ['sometimes', 'integer', 'min:2', 'max:128'],
            'max_players_per_team' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'points_system_id' => [
                'nullable',
                'integer',
                Rule::exists('point_systems', 'id')
                    ->where('status', 1)
                    ->where(static function ($query) use ($scrimId): void {
                        $query->where(static function ($global): void {
                            $global->whereNull('group_id')->whereNull('scrim_series_id');
                        });
                        if (is_numeric($scrimId)) {
                            $query->orWhere('scrim_series_id', (int) $scrimId);
                        }
                    }),
            ],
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

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateDateRange($validator);
            $this->validateBookingWindow($validator);
            $this->validateSlotTimes($validator);
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'game_id.exists' => 'The selected game is invalid or inactive.',
            'whatsapp_number.regex' => 'Please enter a valid WhatsApp number with country code (e.g. +919876543210).',
            'days_of_week.min' => 'Select at least one active weekday.',
            'days_of_week.*.distinct' => 'Duplicate weekdays are not allowed.',
            'points_system_id.exists' => 'The selected point system is not available for this scrim series.',
            'slots.min' => 'Keep at least one daily time slot.',
            'slots.*.start_time.date_format' => 'Start time must use the HH:MM format.',
            'slots.*.end_time.date_format' => 'End time must use the HH:MM format.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'game_id' => 'game',
            'whatsapp_number' => 'WhatsApp number',
            'days_of_week' => 'active weekdays',
            'matches_per_session' => 'matches per session',
            'max_teams_per_slot' => 'max teams per slot',
            'max_players_per_team' => 'max players per team',
            'points_system_id' => 'point system',
            'booking_opens_hours_before' => 'booking open window',
            'booking_closes_minutes_before' => 'booking close window',
            'slots.*.label' => 'slot label',
            'slots.*.start_time' => 'slot start time',
            'slots.*.end_time' => 'slot end time',
            'slots.*.capacity' => 'slot capacity',
        ];
    }

    private function validateDateRange(Validator $validator): void
    {
        $start = $this->input('start_date');
        $end = $this->input('end_date');

        if ($start !== null && $end !== null && strtotime((string) $end) < strtotime((string) $start)) {
            $validator->errors()->add('end_date', 'End date must be on or after the start date.');
        }
    }

    private function validateBookingWindow(Validator $validator): void
    {
        $opensHours = $this->input('booking_opens_hours_before');
        $closesMinutes = $this->input('booking_closes_minutes_before');

        if ($opensHours === null || $closesMinutes === null) {
            return;
        }

        if (((int) $opensHours * 60) <= (int) $closesMinutes && (int) $closesMinutes > 0) {
            $validator->errors()->add(
                'booking_closes_minutes_before',
                'Booking must close after it opens (increase opening hours or reduce closing minutes).',
            );
        }
    }

    private function validateSlotTimes(Validator $validator): void
    {
        $slots = $this->input('slots');
        if (! is_array($slots)) {
            return;
        }

        foreach ($slots as $idx => $slot) {
            $start = $slot['start_time'] ?? null;
            $end = $slot['end_time'] ?? null;

            if (! is_string($start) || ! is_string($end) || $start === '' || $end === '') {
                continue;
            }

            if ($end <= $start) {
                $validator->errors()->add(
                    "slots.{$idx}.end_time",
                    'Slot end time must be after the start time.',
                );
            }
        }
    }
}
